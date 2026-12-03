<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SensorStatus;
use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Resources\Locations\Pages\CreateLocation;
use App\Filament\Resources\Locations\Pages\EditLocation;
use App\Filament\Resources\Locations\Pages\ListLocations;
use App\Filament\Resources\Locations\RelationManagers\SensorsRelationManager;
use App\Filament\Resources\SensorReadings\Pages\ListSensorReadings;
use App\Filament\Resources\SensorReadings\SensorReadingResource;
use App\Filament\Resources\Sensors\Pages\CreateSensor;
use App\Filament\Resources\Sensors\Pages\EditSensor;
use App\Filament\Resources\Sensors\Pages\ListSensors;
use App\Filament\Resources\Sensors\RelationManagers\ReadingsRelationManager;
use App\Filament\Resources\Sensors\SensorResource;
use App\Filament\Resources\WebhookLogs\Pages\ListWebhookLogs;
use App\Filament\Resources\WebhookLogs\WebhookLogResource;
use App\Models\Location;
use App\Models\Sensor;
use App\Models\SensorReading;
use App\Models\User;
use App\Models\WebhookLog;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_every_resource_page_renders(): void
    {
        $reading = SensorReading::factory()->create();
        $sensor = $reading->sensor;
        $log = WebhookLog::factory()->failed()->create();

        $urls = [
            LocationResource::getUrl('index'),
            LocationResource::getUrl('create'),
            LocationResource::getUrl('edit', ['record' => $sensor->location]),
            SensorResource::getUrl('index'),
            SensorResource::getUrl('create'),
            SensorResource::getUrl('edit', ['record' => $sensor]),
            SensorReadingResource::getUrl('index'),
            SensorReadingResource::getUrl('view', ['record' => $reading]),
            WebhookLogResource::getUrl('index'),
            WebhookLogResource::getUrl('view', ['record' => $log]),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_non_admins_cannot_open_resources(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(SensorResource::getUrl('index'))->assertForbidden();
        $this->get(WebhookLogResource::getUrl('index'))->assertForbidden();
    }

    public function test_a_location_is_created_and_links_to_google_maps(): void
    {
        Livewire::test(CreateLocation::class)
            ->fillForm(['name' => 'North tank', 'latitude' => 31.5, 'longitude' => 35.1])
            ->call('create')
            ->assertHasNoFormErrors();

        $location = Location::query()->sole();
        $this->assertSame('https://maps.google.com/?q=31.5000000,35.1000000', $location->googleMapsUrl());

        Livewire::test(ListLocations::class)->assertSee('maps.google.com', escape: false);
    }

    public function test_coordinates_must_come_as_a_pair(): void
    {
        Livewire::test(CreateLocation::class)
            ->fillForm(['name' => 'Half', 'latitude' => 31.5])
            ->call('create')
            ->assertHasFormErrors(['longitude']);
    }

    public function test_deleting_a_location_keeps_its_sensors(): void
    {
        $sensor = Sensor::factory()->create();

        Livewire::test(EditLocation::class, ['record' => $sensor->location_id])
            ->callAction(DeleteAction::class);

        $this->assertNull($sensor->refresh()->location_id);
    }

    public function test_a_sensor_is_created_with_an_uppercase_dev_eui(): void
    {
        Livewire::test(CreateSensor::class)
            ->fillForm(['name' => 'Roof', 'dev_eui' => ' a840416fb662ed49 ', 'tank_height_mm' => 3000])
            ->call('create')
            ->assertHasNoFormErrors();

        $sensor = Sensor::query()->sole();
        $this->assertSame('A840416FB662ED49', $sensor->dev_eui);
        $this->assertSame(SensorStatus::Active, $sensor->status);
    }

    public function test_a_duplicate_or_malformed_dev_eui_is_rejected(): void
    {
        Sensor::factory()->create(['dev_eui' => 'A840416FB662ED49']);

        foreach (['a840416fb662ed49', 'A84041', 'Z840416FB662ED49'] as $devEui) {
            Livewire::test(CreateSensor::class)
                ->fillForm(['name' => 'Other', 'dev_eui' => $devEui])
                ->call('create')
                ->assertHasFormErrors(['dev_eui']);
        }

        $this->assertSame(1, Sensor::query()->count());
    }

    public function test_a_sensor_can_be_edited_without_tripping_over_its_own_dev_eui(): void
    {
        $sensor = Sensor::factory()->create();

        Livewire::test(EditSensor::class, ['record' => $sensor->id])
            ->fillForm(['name' => 'Renamed', 'tank_height_mm' => 2000])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Renamed', $sensor->refresh()->name);
    }

    public function test_the_sensor_list_filters_by_connection_and_battery(): void
    {
        $healthy = Sensor::factory()->create();
        $offline = Sensor::factory()->offline()->create();
        $never = Sensor::factory()->neverSeen()->create();
        $weak = Sensor::factory()->lowBattery()->create();

        Livewire::test(ListSensors::class)
            ->assertCanSeeTableRecords([$healthy, $offline, $never, $weak])
            ->filterTable('online', true)
            ->assertCanSeeTableRecords([$healthy, $weak])
            ->assertCanNotSeeTableRecords([$offline, $never])
            ->filterTable('online', false)
            ->assertCanSeeTableRecords([$offline, $never])
            ->assertCanNotSeeTableRecords([$healthy, $weak])
            ->resetTableFilters()
            ->filterTable('low_battery')
            ->assertCanSeeTableRecords([$weak])
            ->assertCanNotSeeTableRecords([$healthy, $offline, $never]);
    }

    public function test_the_sensor_list_shows_the_fill_level(): void
    {
        $sensor = Sensor::factory()->create(['tank_height_mm' => 2000, 'last_distance_mm' => 500]);

        Livewire::test(ListSensors::class)->assertTableColumnStateSet('fill', 75.0, $sensor);
    }

    public function test_a_sensor_can_be_added_from_its_location(): void
    {
        $location = Location::factory()->create();

        Livewire::test(SensorsRelationManager::class, ['ownerRecord' => $location, 'pageClass' => EditLocation::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['name' => 'New', 'dev_eui' => 'a840410000000001'])
            ->assertHasNoFormErrors();

        $this->assertSame('A840410000000001', $location->sensors()->sole()->dev_eui);
    }

    public function test_a_sensors_readings_are_listed_newest_first_and_read_only(): void
    {
        $sensor = Sensor::factory()->create();
        $old = SensorReading::factory()->for($sensor)->create(['received_at' => now()->subDays(2)]);
        $new = SensorReading::factory()->for($sensor)->create(['received_at' => now()->subHour()]);
        $foreign = SensorReading::factory()->create();

        Livewire::test(ReadingsRelationManager::class, ['ownerRecord' => $sensor, 'pageClass' => EditSensor::class])
            ->assertCanSeeTableRecords([$new, $old], inOrder: true)
            ->assertCanNotSeeTableRecords([$foreign])
            ->assertActionDoesNotExist(TestAction::make(CreateAction::class)->table());
    }

    public function test_readings_filter_by_sensor_and_location(): void
    {
        $first = SensorReading::factory()->create();
        $second = SensorReading::factory()->create();

        Livewire::test(ListSensorReadings::class)
            ->filterTable('sensor', $first->sensor_id)
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->resetTableFilters()
            ->filterTable('location', $second->sensor->location_id)
            ->assertCanSeeTableRecords([$second])
            ->assertCanNotSeeTableRecords([$first]);
    }

    public function test_the_date_filter_uses_days_in_the_display_timezone(): void
    {
        FilamentTimezone::set('Asia/Amman'); // UTC+3

        // 00:30 on 10 March in Amman.
        $inside = SensorReading::factory()->create(['received_at' => '2026-03-09 21:30:00']);
        // 23:30 on 9 March in Amman.
        $before = SensorReading::factory()->create(['received_at' => '2026-03-09 20:30:00']);
        // 00:00 on 11 March in Amman.
        $after = SensorReading::factory()->create(['received_at' => '2026-03-10 21:00:00']);

        Livewire::test(ListSensorReadings::class)
            ->filterTable('received', ['from' => '2026-03-10', 'until' => '2026-03-10'])
            ->assertCanSeeTableRecords([$inside])
            ->assertCanNotSeeTableRecords([$before, $after]);
    }

    public function test_readings_and_webhook_logs_cannot_be_changed(): void
    {
        $reading = SensorReading::factory()->create();
        $log = WebhookLog::factory()->create();

        foreach ([[SensorReadingResource::class, $reading], [WebhookLogResource::class, $log]] as [$resource, $record]) {
            $this->assertFalse($resource::canCreate());
            $this->assertFalse($resource::canEdit($record));
            $this->assertFalse($resource::canDelete($record));
            $this->assertSame(['index', 'view'], array_keys($resource::getPages()));
        }
    }

    public function test_payloads_are_shown_escaped(): void
    {
        $script = '<script>alert(1)</script>';
        $reading = SensorReading::factory()->create(['raw_payload' => ['note' => $script]]);
        $log = WebhookLog::factory()->create(['payload' => ['_raw' => $script]]);

        foreach ([SensorReadingResource::getUrl('view', ['record' => $reading]), WebhookLogResource::getUrl('view', ['record' => $log])] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('&lt;script&gt;alert(1)', escape: false)
                ->assertDontSee($script, escape: false);
        }
    }

    public function test_webhook_logs_filter_by_result(): void
    {
        $ok = WebhookLog::factory()->create();
        $failed = WebhookLog::factory()->failed()->create();

        Livewire::test(ListWebhookLogs::class)
            ->filterTable('failed', true)
            ->assertCanSeeTableRecords([$failed])
            ->assertCanNotSeeTableRecords([$ok]);
    }
}
