# Rawaa (رواء)

LoRaWAN sensor management platform: TTN v3 webhooks, Dragino DDS75 distance sensors, Filament admin panel.

Stack: Laravel 13, Filament 5, PHP 8.3+, PostgreSQL 16. The roadmap is in [PLAN.md](PLAN.md).

## Local development

```bash
composer install
```

```bash
cp .env.example .env && php artisan key:generate
```

```bash
docker compose -f docker-compose.dev.yml up -d --wait
```

```bash
php artisan migrate --seed
```

```bash
php artisan serve
```

Open http://localhost:8000/admin. The local-only demo admin is defined in `database/seeders/DatabaseSeeder.php`.

## TTN webhook

`POST /api/lorawan/webhook`, authenticated with `X-TTN-Secret` or `Authorization: Bearer`, using `TTN_WEBHOOK_SECRET`.
With `php artisan serve` running, send the sample uplink:

```bash
curl -i http://localhost:8000/api/lorawan/webhook -H "Content-Type: application/json" -H "X-TTN-Secret: $(grep '^TTN_WEBHOOK_SECRET=' .env | cut -d= -f2)" --data @tests/Fixtures/ttn_uplink_dds75.json
```

## Rehearse the production stack

```bash
docker compose -p rawaa-prodtest --env-file docker/local-test.env -f docker-compose.yml -f docker-compose.local.yml up -d --build --wait
```

Open http://localhost:8089/admin with the throwaway credentials in `docker/local-test.env`.

## Deploy on Dokploy

1. Point an A record for your domain at the Dokploy server.
2. Create a **Docker Compose** service, connect this Git repository, branch `main`, compose path `./docker-compose.yml`.
3. Enable **Isolated Deployments**, so the database is not on a network shared with other projects.
4. In **Environment**, paste `.env.dokploy.example` and fill in every value.
5. In **Domains**, add your domain for service `app`, container port `8080`, with HTTPS (Let's Encrypt).
6. Check **Preview Compose**: `app` and `db` must share a network. Then deploy.

The panel is in Arabic until the visitor switches it (top bar, or under the login form); set `APP_LOCALE=en` for English.
New texts use `__('English text')` and need an entry in `lang/ar.json`.

On start the `app` container runs the migrations, builds the caches and creates the first admin if no user exists.
The `scheduler` container prunes old webhook logs daily. A missing required variable stops the deployment.

Keep `APP_KEY` and `DB_PASSWORD` unchanged after the first deploy: the database volume keeps its original password.
Set up [backups](#backups) before relying on the data. Optional tuning variables are listed at the end of
`.env.dokploy.example`.

## Backups

The `backup` service dumps the database when it starts (so on every deploy) and then every 24 hours, and deletes
dumps older than 14 days. A failed dump is logged and retried, and the container does not report healthy
without a recent dump.

These dumps live in the `backups` volume **on the same server**. They help after a bad change or a deleted record,
not after losing the server or its volumes. For an off-site copy, add an S3 destination in Dokploy, then in the
Compose service's **Backups** tab schedule a PostgreSQL backup of service `db`, database `rawaa`
([Dokploy docs](https://docs.dokploy.com/docs/core/databases/backups)). Keep `APP_KEY` somewhere safe as well:
it is not in the database.

In a terminal inside the `backup` container:

```bash
rawaa-backup list
```

```bash
rawaa-backup now
```

### Restore

1. Stop the `app` and `scheduler` containers; leave `db` and `backup` running. Readings sent meanwhile are refused,
   and anything newer than the dump will be missing afterwards.
2. In the `backup` container, restore a file from the list:

```bash
rawaa-backup restore /backups/rawaa-YYYYMMDD-HHMMSS.dump
```

3. Start `app` and `scheduler` again. The app applies any newer migrations on start.

The dump is loaded into a new database that then takes the name of the current one. The replaced database is kept
as `rawaa_before_restore_<time>`; drop it once you are satisfied. Dumps made by Dokploy are in another
format: restore those from Dokploy's Backups tab.

## Connect The Things Network

In the TTN application: **Integrations > Webhooks > Add webhook > Custom webhook**.

- Webhook format: JSON
- Base URL: `https://<your-domain>/api/lorawan/webhook`
- Additional header: `X-TTN-Secret` = the value of `TTN_WEBHOOK_SECRET`
- Enabled event types: **Uplink message** only, with an empty path

Then confirm that a real reading arrives: after the sensor's next uplink, **Webhook logs** in the panel shows the call
and **Readings** shows the value. If nothing is logged, check the webhook's status in the TTN console and the Base URL.
A `401` means the header name or the secret is wrong.

## Distance readings and the blind zone

The DDS75 cannot measure anything closer than 280 mm. Mount it so the water never gets that close (at least 300 mm
above the highest level, for example on a short pipe), and on the sensor set **Tank height** (sensor to bottom) and
**Gap above a full tank** (sensor to water when full); the fill level then reads 100% at that gap.

Each reading is labelled:

| Uplink | Measurement | Fill |
|---|---|---|
| 280–7500 mm | Normal | calculated |
| 1–279 mm | Full (blind zone) | 100% |
| 0, and the previous reading (within `RAWAA_ONLINE_WITHIN_HOURS`) was under `RAWAA_NEAR_FULL_MM` (400) or full | Full (blind zone) | 100% |
| 0 otherwise | No echo, check the sensor | none |
| above 7500 mm | Out of range | none |
| sensor flag 0 | Ultrasonic probe not detected | none |

A zero is an inference: Dragino documents it as "ultrasonic sensor not detected", and water in the blind zone,
condensation on the face or a bad aim can all produce it. A tank that jumps from far away to full between two
uplinks is reported as a fault, and one that fouls right after being nearly full keeps showing full.
Readings stored before this labelling have no label.

## Battery and signal

Battery is shown as a percentage with the voltage under it. `RAWAA_BATTERY_FULL_VOLTS` (3.35) and above is 100%,
`RAWAA_BATTERY_EMPTY_VOLTS` (2.9) and below is 0%. It is an estimate: the lithium cell's voltage stays flat for
most of its life and then drops, so 100% means "no sign of wear yet".

| Colour | Voltage |
|---|---|
| Green | above `RAWAA_FAIR_BATTERY_VOLTS` (3.2) |
| Yellow | from `RAWAA_LOW_BATTERY_VOLTS` (3.0) to 3.2 |
| Red, counted as low: replace | below 3.0 |

| Signal | RSSI (dBm) | SNR (dB) |
|---|---|---|
| Excellent | -100 or higher | above 5 |
| Fair | -115 to -101 | -15 to 5 |
| Weak | below -115 | below -15 |

The worse of the two decides.

## Maps

Leaflet 1.9.4 (BSD-2) is kept in `resources/vendor/leaflet` and published with `php artisan filament:assets`
(run it again after editing `resources/js/filament` or `resources/css/filament`). Map images come from
OpenStreetMap, so the viewer's browser contacts `tile.openstreetmap.org`; `RAWAA_MAP_TILES` points elsewhere.
"Use my current location" works only over HTTPS or on localhost.

## Checks

```bash
composer test
```

```bash
composer lint
```

```bash
composer analyse
```
