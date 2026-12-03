<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Resources\Locations\Pages\CreateLocation;
use App\Filament\Resources\Locations\Widgets\LocationsMap;
use App\Filament\Resources\Sensors\Pages\CreateSensor;
use App\Models\Location;
use App\Models\Sensor;
use App\Models\User;
use App\Services\LocationMarkers;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LocationMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_the_location_form_has_a_map_bound_to_the_coordinates(): void
    {
        Livewire::test(CreateLocation::class)
            ->assertSee('rawaaMapPicker', escape: false)
            ->assertSee('data.latitude', escape: false)
            ->assertSee('data.longitude', escape: false)
            ->assertSee('Use my current location');
    }

    public function test_a_location_can_be_created_from_the_sensor_form(): void
    {
        $page = Livewire::test(CreateSensor::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('location_id'), [
                'name' => 'Roof tank',
                'latitude' => '31.6212345',
                'longitude' => '35.0154321',
            ])
            ->assertHasNoFormErrors();

        $location = Location::query()->sole();
        $this->assertSame(['Roof tank', '31.6212345', '35.0154321'], [$location->name, $location->latitude, $location->longitude]);

        $page->fillForm(['name' => 'Probe', 'dev_eui' => 'A840410000000009'])->call('create')->assertHasNoFormErrors();

        $this->assertSame($location->id, Sensor::query()->sole()->location_id);
    }

    public function test_markers_cover_placed_locations_and_flag_trouble(): void
    {
        $healthy = Location::factory()->create(['name' => 'A healthy']);
        Sensor::factory()->for($healthy)->create();
        $troubled = Location::factory()->create(['name' => 'B troubled']);
        Sensor::factory()->for($troubled)->create(['name' => 'Fine']);
        Sensor::factory()->for($troubled)->lowBattery()->create(['name' => 'Weak']);
        $silent = Location::factory()->create(['name' => 'C silent']);
        Sensor::factory()->for($silent)->offline()->create();
        Location::factory()->create(['name' => 'D empty']);
        Location::factory()->create(['name' => 'E unplaced', 'latitude' => null, 'longitude' => null]);

        $markers = app(LocationMarkers::class)->all();

        $this->assertSame(['A healthy', 'B troubled', 'C silent', 'D empty'], array_column($markers, 'name'));
        $this->assertSame(['ok', 'alert', 'alert', 'empty'], array_column($markers, 'state'));
        $this->assertSame(['Fine', 'Weak'], array_column($markers[1]['sensors'], 'name'));
        $this->assertSame([true, false], array_column($markers[1]['sensors'], 'ok'));
    }

    public function test_the_locations_page_shows_the_map_and_counts_sensors_left_off_it(): void
    {
        Sensor::factory()->create(['location_id' => null]);
        Sensor::factory()->for(Location::factory()->create(['latitude' => null, 'longitude' => null]))->create();
        Sensor::factory()->create();

        $this->get(LocationResource::getUrl('index'))->assertOk()->assertSee('rawaaLocationsMap', escape: false);

        Livewire::test(LocationsMap::class)->assertSee('no positioned location): 2');
    }

    public function test_names_cannot_break_out_of_the_map_data(): void
    {
        Sensor::factory()->create(['name' => '"><script>alert(1)</script>']);

        $this->get(LocationResource::getUrl('index'))->assertOk()->assertDontSee('<script>alert(1)', escape: false);
    }
}
