<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\UndecodableUplink;
use App\Services\Dds75Decoder;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Dds75DecoderTest extends TestCase
{
    public function test_it_decodes_a_real_uplink_without_a_temperature_probe(): void
    {
        $uplink = json_decode((string) file_get_contents(base_path('tests/Fixtures/ttn_uplink_dds75.json')), true, flags: JSON_THROW_ON_ERROR);

        $measurement = (new Dds75Decoder)->decode(
            $uplink['uplink_message']['f_port'],
            $uplink['uplink_message']['frm_payload'],
            null,
        );

        $this->assertNotNull($measurement);
        $this->assertSame(3.36, $measurement->batteryV);
        $this->assertSame(1888, $measurement->distanceMm);
        $this->assertNull($measurement->temperatureC);
    }

    public function test_it_reads_positive_and_negative_temperatures(): void
    {
        $this->assertSame(25.0, (new Dds75Decoder)->decode(2, $this->frame(temperature: 250), null)?->temperatureC);
        $this->assertSame(-19.3, (new Dds75Decoder)->decode(2, $this->frame(temperature: 0xFF3F), null)?->temperatureC);
    }

    public function test_the_temperature_divisor_is_configurable(): void
    {
        config()->set('rawaa.dds75.temperature_divisor', 100);

        $this->assertSame(25.0, (new Dds75Decoder)->decode(2, $this->frame(temperature: 2500), null)?->temperatureC);
    }

    public function test_the_two_flag_bits_are_not_part_of_the_battery_voltage(): void
    {
        $this->assertSame(3.3, (new Dds75Decoder)->decode(2, $this->frame(battery: 0xC000 | 3300), null)?->batteryV);
    }

    #[DataProvider('distances')]
    public function test_it_rejects_distances_outside_the_sensor_range(int $raw, ?int $expected): void
    {
        $this->assertSame($expected, (new Dds75Decoder)->decode(2, $this->frame(distance: $raw), null)?->distanceMm);
    }

    /**
     * @return array<string, array{int, ?int}>
     */
    public static function distances(): array
    {
        return [
            'no ultrasonic sensor' => [0, null],
            'invalid marker' => [20, null],
            'below range' => [279, null],
            'minimum' => [280, 280],
            'maximum' => [7500, 7500],
            'above range' => [7501, null],
        ];
    }

    public function test_a_missing_ultrasonic_sensor_flag_discards_the_distance(): void
    {
        $this->assertNull((new Dds75Decoder)->decode(2, $this->frame(sensorFlag: 0), null)?->distanceMm);
    }

    public function test_it_accepts_every_supported_decoded_payload_key(): void
    {
        $dragino = (new Dds75Decoder)->decode(2, null, ['Bat' => 3.31, 'Distance' => 1200, 'TempC_DS18B20' => '21.50']);
        $generic = (new Dds75Decoder)->decode(null, null, ['BatV' => 3.4, 'distance_mm' => '900']);

        $this->assertSame([3.31, 1200, 21.5], [$dragino?->batteryV, $dragino?->distanceMm, $dragino?->temperatureC]);
        $this->assertSame([3.4, 900, null], [$generic?->batteryV, $generic?->distanceMm, $generic?->temperatureC]);
    }

    public function test_the_raw_frame_overrides_a_misleading_formatter_temperature(): void
    {
        $measurement = (new Dds75Decoder)->decode(2, 'DSIHYAAMzAE=', ['Bat' => 3.362, 'Distance' => 1888, 'TempC_DS18B20' => '32.76']);

        $this->assertNull($measurement?->temperatureC);
    }

    public function test_unrelated_decoded_keys_fall_back_to_the_raw_frame(): void
    {
        $this->assertSame(1888, (new Dds75Decoder)->decode(2, 'DSIHYAAMzAE=', ['other' => 1])?->distanceMm);
    }

    public function test_device_status_uplinks_carry_no_measurement(): void
    {
        $this->assertNull((new Dds75Decoder)->decode(5, base64_encode("\x27\x01\x00\x01\x00\x0B\x45"), null));
    }

    #[DataProvider('brokenFrames')]
    public function test_it_fails_loudly_on_a_frame_it_cannot_read(?string $frame): void
    {
        $this->expectException(UndecodableUplink::class);

        (new Dds75Decoder)->decode(2, $frame, null);
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function brokenFrames(): array
    {
        return [
            'missing' => [null],
            'empty' => [''],
            'not base64' => ['!!!!'],
            'too short' => [base64_encode("\x0D\x22")],
            'too long' => [base64_encode(str_repeat("\x01", 9))],
        ];
    }

    private function frame(int $battery = 3300, int $distance = 1500, int $temperature = 250, int $sensorFlag = 1): string
    {
        return base64_encode(pack('nnCnC', $battery, $distance, 0, $temperature, $sensorFlag));
    }
}
