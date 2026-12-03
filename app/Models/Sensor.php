<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DistanceStatus;
use App\Enums\SensorStatus;
use App\Services\FillLevelCalculator;
use Database\Factories\SensorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'location_id', 'name', 'dev_eui', 'model', 'tank_height_mm', 'sensor_offset_mm', 'status',
    'last_distance_mm', 'last_distance_status', 'last_battery_v', 'last_rssi', 'last_snr', 'last_seen_at', 'notes',
])]
class Sensor extends Model
{
    /** @use HasFactory<SensorFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'model' => 'DDS75-LB2',
        'status' => 'active',
        'sensor_offset_mm' => 0,
    ];

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return HasMany<SensorReading, $this>
     */
    public function readings(): HasMany
    {
        return $this->hasMany(SensorReading::class);
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->gte(self::onlineThreshold());
    }

    public function hasLowBattery(): bool
    {
        return $this->last_battery_v !== null
            && (float) $this->last_battery_v < config()->float('rawaa.low_battery_volts');
    }

    /** Fill level from the latest distance and the tank height as it is configured now. */
    public function fillPercentage(): ?float
    {
        return app(FillLevelCalculator::class)
            ->percentage($this->last_distance_mm, $this->tank_height_mm, $this->sensor_offset_mm, $this->last_distance_status);
    }

    /**
     * @param  Builder<Sensor>  $query
     */
    #[Scope]
    protected function online(Builder $query): void
    {
        $query->where('last_seen_at', '>=', self::onlineThreshold());
    }

    /**
     * @param  Builder<Sensor>  $query
     */
    #[Scope]
    protected function lowBattery(Builder $query): void
    {
        $query->where('last_battery_v', '<', config()->float('rawaa.low_battery_volts'));
    }

    /**
     * DevEUIs are compared as uppercase strings everywhere.
     *
     * @return Attribute<string, string>
     */
    protected function devEui(): Attribute
    {
        return Attribute::set(fn (string $value): string => strtoupper(trim($value)));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SensorStatus::class,
            'tank_height_mm' => 'integer',
            'sensor_offset_mm' => 'integer',
            'last_distance_status' => DistanceStatus::class,
            'last_distance_mm' => 'integer',
            'last_battery_v' => 'decimal:2',
            'last_rssi' => 'integer',
            'last_snr' => 'decimal:2',
            'last_seen_at' => 'datetime',
        ];
    }

    private static function onlineThreshold(): Carbon
    {
        return now()->subHours(config()->integer('rawaa.online_within_hours'));
    }
}
