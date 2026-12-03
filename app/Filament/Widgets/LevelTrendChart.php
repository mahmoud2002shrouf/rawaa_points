<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Data\TrendPoint;
use App\Enums\TrendMetric;
use App\Enums\TrendPeriod;
use App\Models\Sensor;
use App\Services\ReadingTrend;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersForm;

class LevelTrendChart extends ChartWidget
{
    use HasFiltersForm;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    protected ?string $maxHeight = '320px';

    public function getHeading(): string
    {
        return __('Level trend');
    }

    public function getDescription(): string
    {
        $sensor = $this->selectedSensor();

        if ($sensor === null) {
            return __('No sensors yet.');
        }

        $description = $sensor->name.' · '.$this->metric()->getLabel().' · '.$this->period()->getLabel();

        if ($this->metric() === TrendMetric::Fill && $sensor->tank_height_mm === null) {
            return $description.' · '.__('Set the tank height to calculate the fill level.');
        }

        return $description;
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('sensor')->label(__('Sensor'))
                // A plain array: with a closure the searchable dropdown opened empty inside the chart widget.
                ->options(Sensor::query()->orderBy('name')->pluck('name', 'id')->all())
                ->default(fn (): ?int => $this->mostRecentlySeenSensor()?->id)
                ->searchable()
                ->selectablePlaceholder(false),
            Select::make('metric')->label(__('Value'))
                ->options(TrendMetric::class)->default(TrendMetric::Distance->value)->selectablePlaceholder(false),
            Select::make('period')->label(__('Period'))
                ->options(TrendPeriod::class)->default(TrendPeriod::Week->value)->selectablePlaceholder(false),
        ]);
    }

    /**
     * The default 2:1 ratio leaves a sliver on a phone; wide screens stay capped by $maxHeight.
     *
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return ['aspectRatio' => 1.2];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $sensor = $this->selectedSensor();
        $points = $sensor === null ? [] : app(ReadingTrend::class)->points($sensor, $this->metric(), $this->period());
        $timezone = FilamentTimezone::get();

        return [
            'datasets' => [[
                'label' => $this->metric()->getLabel(),
                'data' => array_map(fn (TrendPoint $point): float => $point->value, $points),
                'pointRadius' => 1,
                'tension' => 0.2,
            ]],
            'labels' => array_map(fn (TrendPoint $point): string => $point->at->setTimezone($timezone)->format('m-d H:i'), $points),
        ];
    }

    public function isEmpty(): bool
    {
        return ($this->getCachedData()['labels'] ?? []) === [];
    }

    private function selectedSensor(): ?Sensor
    {
        $id = $this->filters['sensor'] ?? null;

        // A deleted or missing choice falls back to the default sensor.
        return (is_numeric($id) ? Sensor::query()->find((int) $id) : null) ?? $this->mostRecentlySeenSensor();
    }

    private function mostRecentlySeenSensor(): ?Sensor
    {
        return Sensor::query()->orderByRaw('last_seen_at desc nulls last')->orderBy('id')->first();
    }

    private function metric(): TrendMetric
    {
        return $this->enumFilter('metric', TrendMetric::class) ?? TrendMetric::Distance;
    }

    private function period(): TrendPeriod
    {
        return $this->enumFilter('period', TrendPeriod::class) ?? TrendPeriod::Week;
    }

    /**
     * @template T of \BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T|null
     */
    private function enumFilter(string $name, string $enum): ?\BackedEnum
    {
        $value = $this->filters[$name] ?? null;

        if ($value instanceof $enum) {
            return $value;
        }

        return is_string($value) ? $enum::tryFrom($value) : null;
    }
}
