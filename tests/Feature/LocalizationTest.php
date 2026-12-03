<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Resources\Locations\Pages\CreateLocation;
use App\Filament\Resources\SensorReadings\SensorReadingResource;
use App\Filament\Resources\Sensors\SensorResource;
use App\Filament\Resources\WebhookLogs\WebhookLogResource;
use App\Http\Middleware\SetLocale;
use App\Models\SensorReading;
use App\Models\User;
use App\Models\WebhookLog;
use App\Support\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_translated_string_has_an_arabic_version(): void
    {
        $arabic = json_decode(File::get(lang_path('ar.json')), true, flags: JSON_THROW_ON_ERROR);
        $used = [];

        foreach ([...File::allFiles(app_path()), ...File::allFiles(resource_path('views'))] as $file) {
            preg_match_all("/__\('((?:[^'\\\\]|\\\\.)+)'/", $file->getContents(), $matches);
            $used = [...$used, ...$matches[1]];
        }

        // Keys with "::" belong to packages that ship their own translations.
        $used = array_filter($used, fn (string $key): bool => ! str_contains($key, '::'));

        $this->assertNotEmpty($used);
        $this->assertSame([], array_values(array_diff($used, array_keys($arabic))));
    }

    public function test_the_login_page_follows_the_chosen_language(): void
    {
        $this->get('/admin/login')->assertSee('dir="ltr"', escape: false)->assertSee('العربية');

        $this->withCookie(Locales::COOKIE, 'ar')->get('/admin/login')
            ->assertSee('dir="rtl"', escape: false)
            ->assertSee('رواء')
            ->assertSee('English');
    }

    public function test_every_page_renders_in_arabic(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $reading = SensorReading::factory()->create(['rssi' => -80]);
        $log = WebhookLog::factory()->failed()->create();

        $pages = [
            '/admin' => 'لوحة',
            LocationResource::getUrl('index') => 'المواقع',
            LocationResource::getUrl('edit', ['record' => $reading->sensor->location]) => 'الحساسات',
            SensorResource::getUrl('index') => 'الحساسات',
            SensorResource::getUrl('edit', ['record' => $reading->sensor]) => 'ارتفاع الخزان',
            SensorReadingResource::getUrl('index') => 'القراءات',
            SensorReadingResource::getUrl('view', ['record' => $reading]) => 'عداد الرسائل',
            WebhookLogResource::getUrl('index') => 'رمز الحالة',
            WebhookLogResource::getUrl('view', ['record' => $log]) => 'البيانات الخام',
        ];

        foreach ($pages as $url => $text) {
            $this->withCookie(Locales::COOKIE, 'ar')->get($url)->assertOk()->assertSee($text);
        }
    }

    public function test_form_errors_are_in_arabic(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        app()->setLocale('ar');

        Livewire::test(CreateLocation::class)
            ->call('create')
            ->assertSee('مطلوب');
    }

    public function test_switching_the_language_remembers_it_and_returns_to_the_page(): void
    {
        $this->get('/locale/ar', ['referer' => url('/admin/sensors')])
            ->assertRedirect(url('/admin/sensors'))
            ->assertCookie(Locales::COOKIE, 'ar');
    }

    public function test_switching_never_redirects_to_another_site(): void
    {
        $this->get('/locale/en', ['referer' => 'https://evil.example/admin'])->assertRedirect(url('/admin'));
    }

    public function test_unknown_languages_are_refused_or_ignored(): void
    {
        $this->get('/locale/fr')->assertNotFound();

        $this->withCookie(Locales::COOKIE, 'fr')->get('/admin/login')->assertSee('lang="en"', escape: false);
    }

    public function test_the_language_survives_livewire_requests(): void
    {
        $this->get('/admin/login');

        $this->assertContains(SetLocale::class, Livewire::getPersistentMiddleware());
    }
}
