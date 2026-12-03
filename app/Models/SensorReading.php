<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SensorReadingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sensor_id', 'distance_mm', 'fill_percentage', 'battery_v', 'temperature_c',
    'rssi', 'snr', 'f_cnt', 'raw_payload', 'decoded_payload', 'received_at',
])]
class SensorReading extends Model
{
    /** @use HasFactory<SensorReadingFactory> */
    use HasFactory;

    /** Keeps the microseconds of received_at when saving. */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * @return BelongsTo<Sensor, $this>
     */
    public function sensor(): BelongsTo
    {
        return $this->belongsTo(Sensor::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance_mm' => 'integer',
            'fill_percentage' => 'decimal:2',
            'battery_v' => 'decimal:2',
            'temperature_c' => 'decimal:2',
            'rssi' => 'integer',
            'snr' => 'decimal:2',
            'f_cnt' => 'integer',
            'raw_payload' => 'array',
            'decoded_payload' => 'array',
            'received_at' => 'datetime',
        ];
    }
}
