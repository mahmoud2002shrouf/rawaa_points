<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Sensor;
use App\Models\SensorReading;
use App\Models\WebhookLog;
use App\Services\FillLevelCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoDataSeeder extends Seeder
{
    private const DAYS_OF_HISTORY = 7;

    public function run(FillLevelCalculator $calculator): void
    {
        if (app()->isProduction() || Sensor::query()->exists()) {
            return;
        }

        $farm = Location::factory()->create(['name' => 'خزان المزرعة', 'address' => 'الأغوار']);
        $plant = Location::factory()->create(['name' => 'محطة الضخ', 'address' => 'عمّان']);
        $school = Location::factory()->create(['name' => 'خزان المدرسة', 'address' => 'إربد']);

        // [name, location, DevEUI suffix, tank height, hours since last uplink, battery, status]
        $sensors = [
            ['Farm tank A', $farm, '01', 3000, 0, 3.55, 'active'],
            ['Farm tank B', $farm, '02', 2500, 0, 3.12, 'active'],
            ['Pump intake', $plant, '03', 4000, 0, 3.48, 'active'],
            ['Pump reserve', $plant, '04', 4000, 72, 3.41, 'inactive'],
            ['School roof tank', $school, '05', 1500, 0, 3.60, 'maintenance'],
            ['Unassigned probe', null, '06', null, 0, 3.52, 'active'],
        ];

        foreach ($sensors as [$name, $location, $suffix, $height, $silentHours, $battery, $status]) {
            $sensor = Sensor::factory()->neverSeen()->create([
                'name' => $name,
                'location_id' => $location?->id,
                'dev_eui' => 'A8404100000000'.$suffix,
                'tank_height_mm' => $height,
                'status' => $status,
            ]);

            $this->seedHistory($sensor, $calculator, now()->subHours($silentHours), $battery);
        }

        WebhookLog::factory()->count(5)->create();
        WebhookLog::factory()->failed()->count(2)->create();
    }

    private function seedHistory(Sensor $sensor, FillLevelCalculator $calculator, Carbon $latest, float $battery): void
    {
        $hours = self::DAYS_OF_HISTORY * 24;
        $maxDistance = ($sensor->tank_height_mm ?? 3000) - 50;
        $reading = null;

        for ($age = $hours; $age >= 0; $age--) {
            // A tank that drains and refills over roughly two days.
            $wave = (sin(($hours - $age) / 48 * 2 * M_PI) + 1) / 2;
            $distance = (int) round(300 + $wave * ($maxDistance - 300)) + random_int(-15, 15);
            $voltage = round($battery + $age / $hours * 0.05, 2);

            $reading = SensorReading::factory()->for($sensor)->create([
                'distance_mm' => $distance,
                'fill_percentage' => $calculator->percentage($distance, $sensor->tank_height_mm),
                'battery_v' => $voltage,
                'decoded_payload' => ['Bat' => $voltage, 'Distance' => $distance],
                'f_cnt' => $hours - $age + 1,
                'received_at' => $latest->copy()->subHours($age),
            ]);
        }

        $sensor->update([
            'last_distance_mm' => $reading->distance_mm,
            'last_battery_v' => $reading->battery_v,
            'last_rssi' => $reading->rssi,
            'last_snr' => $reading->snr,
            'last_seen_at' => $reading->received_at,
        ]);
    }
}
