# خطة تنفيذ رواء (Rawaa): منصة إدارة حساسات LoRaWAN

تاريخ الخطة: 2026-12-03

## 1. الهدف

تطبيق يستقبل قراءات حساسات Dragino DDS75-LB2 من TTN v3 عبر webhook، يخزنها، يعرضها في لوحة Filament عربي/إنجليزي، ويُنشر على Dokploy.

المسار الأساسي: `الحساس → Gateway → TTN → POST /api/lorawan/webhook → PostgreSQL → /admin`

## 2. قرارات قبل البدء

### 2.1 الإصدارات (تمت الموافقة: Laravel 13 + Filament 5)

| المكوّن | المواصفات | المقترح | السبب |
|---|---|---|---|
| Laravel | 11 | **13** | تحديثات الأمان لـ 11 انتهت في 2026-03-12 |
| Filament | v3 | **v5** | v3 صار تحديثات أمان فقط (حتى يناير 2028) |
| PHP | 8.3 | 8.3 | بدون تغيير |
| PostgreSQL | 16 | 16 | بدون تغيير |

- البقاء على Laravel 11 يعني تطبيقاً معرّضاً للإنترنت بدون ترقيعات أمنية، وقد يرفض Composer الحديث تثبيت حزم عليها تنبيهات أمنية.
- المصادر: [Laravel releases](https://laravel.com/docs/13.x/releases)، [توافق إصدارات Filament](https://filafly.com/guides/filament-version-compatibility) (مصدر غير رسمي، يُؤكَّد عند التثبيت).

### 2.2 قرارات تقنية معتمدة في الخطة

- **بدون Redis في النسخة الأولى:** المعالجة متزامنة، والـ cache والـ session على قاعدة البيانات.
- **صورة Docker:** `serversideup/php:8.3-fpm-nginx` متعددة المراحل (Node 20 لبناء الأصول)، والمنفذ الداخلي 8080.
- **الوقت:** التخزين UTC، والعرض حسب `APP_DISPLAY_TIMEZONE`.
- **اللغة:** ملفات `lang/ar` و `lang/en` مع مبدّل لغة، و RTL من Filament.
- **Git:** مستودع مستقل داخل `rawaa_sessor`.

## 3. صيغة payload الحساس (تم التحقق جزئياً)

المصدر: [wiki Dragino DDS75-LB](https://wiki.dragino.com/docs/LoRaWAN-End-Node/distance-level-detection/dds75-lb/) و [الـ decoder الرسمي](https://github.com/dragino/dragino-end-node-decoder/tree/main/DDS75-LB). كلاهما لـ DDS75-LB، ولم أتحقق من وجود فرق في LB2.

Uplink على `fPort 2`، طوله 8 بايت:

| البايت | الحقل | التحويل |
|---|---|---|
| 0-1 | البطارية | `(value & 0x3FFF) / 1000` فولت |
| 2-3 | المسافة | mm |
| 4 | Interrupt flag | 0 أو 1 |
| 5-6 | حرارة DS18B20 | signed، المقسوم عليه محل خلاف (انظر تحت) |
| 7 | Sensor flag | 1 = حساس الألتراسونيك موجود |

قواعد الـ decoder:

- يعمل فقط على `fPort 2` بطول 8 بايت. رسالة `fPort 5` (حالة الجهاز) تُسجَّل ولا تُحوَّل لقراءة.
- المسافة `0` أو أقل من 280mm (أدنى المدى) أو أكثر من 7500mm تُخزَّن `null` مع حالة للقياس (`distance_status`)، ويبقى الـ raw محفوظاً. التفاصيل في README.
- **الحرارة:** الـ wiki يقسم على 10 والـ decoder الرسمي على 100. نعتمد 10 كقيمة قابلة للضبط في config، ونؤكدها بقراءة من جهاز حقيقي. قيمة "غير موصول" `0x0CCC` تُخزَّن `null`.
- مفاتيح `decoded_payload`: `Bat` / `BatV`، `Distance` / `distance_mm`، `TempC_DS18B20` (قد تأتي نصاً).

**عينة حقيقية (2026-12-03):** `DSIHYAAMzAE=` على `fPort 2` تعطي 3.362V و 1888mm، وحرارة `0x0CCC` (لا يوجد مجس). لا يوجد `decoded_payload`، أي أن فك البايتات في التطبيق هو المسار الفعلي. المقسوم عليه للحرارة ما زال غير محسوم لأن المجس غير موصول. الحرارة تُقرأ من الـ raw حتى لو وُجد `decoded_payload`.

**شكل جسم الـ webhook:** هو محتوى `data` من Live data (بدون الغلاف الخارجي): `end_device_ids`، `correlation_ids`، `received_at`، `uplink_message`. العينة المنقحة في `tests/Fixtures/ttn_uplink_dds75.json`. القيم الفارغة أو `0` أو `false` تُحذف من الرسالة ([Data Formats](https://www.thethingsindustries.com/docs/integrations/data-formats/)).

## 4. إضافات على المواصفات

| الموضوع | المعالجة |
|---|---|
| إعادة إرسال نفس الرسالة | unique على `(sensor_id, received_at)` والرد 200 |
| رسائل تصل بغير ترتيب | `last_*` تتحدث فقط إذا كانت القراءة أحدث |
| طلبان متزامنان لحساس جديد | `createOrFirst` مع `lockForUpdate` داخل transaction |
| إغراق `webhook_logs` بطلبات بدون توكن | rate limit، ولا نخزن payload طلبات 401 |
| تضخم الجداول | حذف دوري لـ `webhook_logs` (30 يوم افتراضياً) عبر خدمة `scheduler` |
| رسائل بدون uplink (join وغيره) | تُسجَّل ويُرد 200 `ignored` |
| JSON ناقص أو `dev_eui` غير صالح | 422 مع تسجيل السبب |
| الأخطاء غير المتوقعة | تُسجَّل خارج الـ transaction ثم يعاد رميها (500) |
| دخول `/admin` في production | `User` يطبق `FilamentUser::canAccessPanel` مع عمود `is_admin` |
| HTTPS خلف Traefik | trusted proxies و `APP_URL` و `APP_KEY` ثابت |
| حدود البطارية والاتصال | `3.2V` و `24h` في `config/rawaa.php` |

معادلة التعبئة: `fill = clamp((tank_height - distance) / tank_height * 100, 0, 100)`.
ملاحظة تركيب: بسبب أدنى مدى 280mm، يجب تركيب الحساس أعلى من أقصى منسوب للماء بهذه المسافة على الأقل. إذا كان `tank_height_mm` يُقاس من الحساس للقاع فلا نحتاج حقلاً إضافياً.

## 5. هيكل الملفات الرئيسي

```
app/
  Data/TtnUplink.php                  DTO
  Enums/SensorStatus.php
  Http/Controllers/Api/TtnWebhookController.php
  Http/Middleware/VerifyTtnSecret.php
  Http/Requests/TtnUplinkRequest.php
  Models/{Location,Sensor,SensorReading,WebhookLog,User}.php
  Services/TtnPayloadService.php      تحليل وحفظ
  Services/Dds75Decoder.php           فك البايتات
  Services/FillLevelCalculator.php
  Filament/Resources/...              4 resources
  Filament/Widgets/...                3 widgets
  Console/Commands/EnsureAdminUser.php
config/{rawaa,services}.php
database/{migrations,factories,seeders}
lang/{ar,en}
tests/{Unit,Feature}
docker/entrypoint.d/50-rawaa.sh
Dockerfile, docker-compose.yml, docker-compose.dev.yml, .env.example, README.md
```

## 6. مراحل التنفيذ

| # | المرحلة | المخرجات | معيار القبول |
|---|---|---|---|
| 1 | التأسيس | git، مشروع Laravel، Filament، PostgreSQL محلي عبر Docker، Pint و Larastan | `/admin` يفتح محلياً ويتصل بالقاعدة |
| 2 | قاعدة البيانات | 4 migrations، models، enum، factories، demo seeder | `migrate:fresh --seed` ينجح |
| 3 | الـ decoder وحساب التعبئة | `Dds75Decoder`، `FillLevelCalculator` | unit tests تشمل الحرارة السالبة والقيم غير الصالحة |
| 4 | الـ webhook | middleware، request، service، controller، logging | `TtnWebhookTest` ناجح (انظر القسم 7) |
| 5 | Resources | Location، Sensor، SensorReading و WebhookLog (قراءة فقط)، relation managers، فلاتر | CRUD يعمل، ولا يمكن تعديل القراءات |
| 6 | Dashboard | Stats، Chart مع اختيار الحساس والفترة، آخر 10 قراءات | الأرقام تطابق بيانات الـ seeder |
| 7 | العربية و RTL | ترجمات، مبدّل لغة، مراجعة بصرية | كل الشاشات سليمة باللغتين، desktop و mobile |
| 8 | Docker و Dokploy | Dockerfile، compose (`app`، `db`، `scheduler`)، entrypoint، `.env.example` | `docker compose up` من الصفر يعطي تطبيقاً جاهزاً مع admin |
| 9 | التوثيق والربط | README: خطوات Dokploy وإعداد webhook في TTN، ونسخ احتياطي للقاعدة | قراءة حقيقية من TTN تظهر في اللوحة |

الترتيب متسلسل. المراحل 1-4 تعطي نظاماً يستقبل البيانات، فيمكن نشره مبكراً حتى لا تضيع قراءات.

سكربت الإقلاع: `migrate --force` ثم `config:cache`، `route:cache`، `view:cache`، `filament:optimize` ثم إنشاء الـ admin إذا لم يوجد مستخدمون.

**حالة التنفيذ:** المرحلة 9: النسخ الاحتياطي (خدمة `backup` في compose) والتوثيق وتمرير إعدادات `RAWAA_*` تمت، والمتبقي تأكيد وصول قراءة حقيقية من TTN على السيرفر. وأضيفت معالجة المنطقة العمياء (حالة لكل قياس، ومسافة تركيب الحساس فوق منسوب الامتلاء). المراحل 1 إلى 8 مكتملة (2026-12-03، المرحلة 8 قُدّمت)، والنشر على Dokploy تم. إضافة بعد الخطة: اختيار الموقع من الخريطة (أو الموقع الحالي) من صفحة الموقع ومن نموذج الحساس، وخريطة لكل المواقع وحساساتها (Leaflet و OpenStreetMap). لغة اللوحة الافتراضية في النشر عربية (`APP_LOCALE`)، والترجمات في `lang/ar.json` و `lang/ar/validation.php`، والإنجليزية هي مفاتيح النصوص نفسها. `APP_DISPLAY_TIMEZONE` يضبط توقيت العرض في اللوحة (افتراضياً UTC). لا توجد مرحلة Node/Vite في الـ Dockerfile لأن أصول Filament جاهزة ولا شيء يُبنى بـ Vite. `FillLevelCalculator` أُنجز ضمن المرحلة 2. عمود `is_admin` و `canAccessPanel` أُنجزا ضمنها.

## 7. الاختبارات

تعمل على PostgreSQL (بسبب `jsonb`).

- 401: بدون توكن، توكن خاطئ، وسر غير مضبوط في السيرفر.
- كلا الطريقتين: `X-TTN-Secret` و `Authorization: Bearer`.
- uplink مع `decoded_payload`.
- uplink مع `frm_payload` فقط، مثال: `DOQF3AAA+gE=` يعطي 3.300V، 1500mm، 25.0°C.
- auto-provisioning، وتطبيع `dev_eui` لأحرف كبيرة.
- حساب `fill_percentage` وحدوده.
- التكرار، والترتيب المعكوس، و `fPort 5`، و payload تالف.
- `received_at` بدقة nanoseconds كما يرسلها TTN.

## 8. المطلوب منك

| متى | المطلوب |
|---|---|
| قبل المرحلة 4 (مستحسن) | عينة JSON حقيقية من TTN (Live data) لجهاز DDS75-LB2 |
| قبل المرحلة 8 | الدومين، ومستودع Git الذي سيسحب منه Dokploy |
| المرحلة 9 | ضبط webhook في TTN Console والأسرار في Dokploy |

## 9. خارج النسخة الأولى

تنبيهات (بطارية، انقطاع، منسوب)، أدوار وصلاحيات متعددة، downlink لتغيير فترة الإرسال، خريطة للمواقع، تصدير CSV/Excel.
