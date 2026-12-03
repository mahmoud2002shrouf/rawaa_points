<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\TrendPoint;
use App\Enums\TrendMetric;
use App\Enums\TrendPeriod;
use App\Models\Sensor;
use Illuminate\Support\Carbon;

final class ReadingTrend
{
    /**
     * One sensor's history, oldest first. Longer periods are averaged per
     * time bucket; readings without a value for the metric are left out.
     *
     * @return list<TrendPoint>
     */
    public function points(Sensor $sensor, TrendMetric $metric, TrendPeriod $period): array
    {
        $column = $metric->column();
        $bucket = $period->bucket();

        $query = $sensor->readings()->getQuery()->toBase()
            ->where('received_at', '>=', $period->start()->utc())
            ->whereNotNull($column);

        // Column and interval come from the enums above, never from input.
        if ($bucket === null) {
            $query->selectRaw("received_at as at, {$column} as value")->orderBy('received_at');
        } else {
            $query->selectRaw("date_bin('{$bucket}', received_at, timestamp '2000-01-01') as at, avg({$column}) as value")
                ->groupByRaw('1')
                ->orderByRaw('1');
        }

        return array_values($query->get()
            ->map(fn (object $row): TrendPoint => new TrendPoint(
                at: Carbon::parse($row->at, 'UTC'),
                value: round((float) $row->value, 2),
            ))
            ->all());
    }
}
