<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\Dds75Measurement;
use App\Data\IngestResult;
use App\Data\TtnUplink;
use App\Exceptions\UndecodableUplink;
use App\Models\Sensor;
use App\Models\SensorReading;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class TtnPayloadService
{
    public function __construct(
        private readonly Dds75Decoder $decoder,
        private readonly FillLevelCalculator $fillLevel,
        private readonly BlindZoneResolver $blindZone,
    ) {}

    /**
     * @throws UndecodableUplink
     */
    public function ingest(TtnUplink $uplink): IngestResult
    {
        if (! $uplink->isUplink || ! $uplink->hasApplicationData()) {
            return $this->ignored($uplink, 'Not an uplink with application data.');
        }

        $measurement = $this->decoder->decode($uplink->fPort, $uplink->frmPayload, $uplink->decodedPayload);

        if ($measurement === null) {
            return $this->ignored($uplink, "No measurement on fPort {$uplink->fPort}.");
        }

        $result = DB::transaction(fn (): IngestResult => $this->store($uplink, $measurement), attempts: 3);

        Log::info("ttn.uplink.{$result->status}", ['dev_eui' => $uplink->devEui, 'reading_id' => $result->readingId]);

        return $result;
    }

    private function store(TtnUplink $uplink, Dds75Measurement $measurement): IngestResult
    {
        $sensor = $this->lockSensor($uplink->devEui);
        $receivedAt = $uplink->receivedAt->format('Y-m-d H:i:s.u');

        // The sensor row is locked, so concurrent redeliveries arrive here one at a time.
        $existing = $sensor->readings()->where('received_at', $receivedAt)->first();

        if ($existing !== null) {
            return IngestResult::duplicate($existing->id);
        }

        $status = $this->blindZone->resolve($sensor, $measurement->distanceStatus, $uplink->receivedAt);

        $reading = SensorReading::create([
            'sensor_id' => $sensor->id,
            'distance_mm' => $measurement->distanceMm,
            'distance_status' => $status,
            'fill_percentage' => $this->fillLevel->percentage($measurement->distanceMm, $sensor->tank_height_mm, $sensor->sensor_offset_mm, $status),
            'battery_v' => $measurement->batteryV,
            'temperature_c' => $measurement->temperatureC,
            'rssi' => $uplink->rssi,
            'snr' => $uplink->snr,
            'f_cnt' => $uplink->fCnt,
            'raw_payload' => $uplink->rawPayload,
            'decoded_payload' => $uplink->decodedPayload,
            'received_at' => $receivedAt,
        ]);

        $seenAt = $uplink->receivedAt->startOfSecond();

        // A late, older uplink is kept as history but must not overwrite the latest state.
        if ($sensor->last_seen_at === null || $seenAt->greaterThanOrEqualTo($sensor->last_seen_at)) {
            $sensor->update([
                'last_distance_mm' => $measurement->distanceMm,
                'last_distance_status' => $status,
                'last_battery_v' => $measurement->batteryV,
                'last_rssi' => $uplink->rssi,
                'last_snr' => $uplink->snr,
                'last_seen_at' => $seenAt,
            ]);
        }

        return IngestResult::stored($reading->id);
    }

    /** Unknown devices are registered on first contact, so no telemetry is lost. */
    private function lockSensor(string $devEui): Sensor
    {
        $sensor = Sensor::query()->firstOrCreate(['dev_eui' => $devEui], ['name' => "Auto: {$devEui}"]);

        if ($sensor->wasRecentlyCreated) {
            Log::info('ttn.sensor.provisioned', ['dev_eui' => $devEui, 'sensor_id' => $sensor->id]);
        }

        return Sensor::query()->lockForUpdate()->findOrFail($sensor->id);
    }

    private function ignored(TtnUplink $uplink, string $reason): IngestResult
    {
        Log::info('ttn.uplink.ignored', ['dev_eui' => $uplink->devEui, 'reason' => $reason]);

        return IngestResult::ignored($reason);
    }
}
