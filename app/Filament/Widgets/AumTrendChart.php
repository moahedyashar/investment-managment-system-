<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\PerformanceSnapshot;
use Filament\Widgets\ChartWidget;

/**
 * AUM over time from the daily performance snapshots. Uses Filament's bundled
 * chart widget (Chart.js); the investor portal uses ApexCharts where we control
 * the asset pipeline.
 */
class AumTrendChart extends ChartWidget
{
    protected static ?string $heading = 'Assets under management (trend)';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $snapshots = PerformanceSnapshot::query()
            ->where('currency', config('ims.base_currency'))
            ->orderBy('captured_on')
            ->limit(60)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'AUM',
                    'data' => $snapshots->map(fn (PerformanceSnapshot $s): float => $s->aum_minor / 100)->all(),
                    'borderColor' => '#2b3d57',
                    'backgroundColor' => 'rgba(43, 61, 87, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $snapshots->map(fn (PerformanceSnapshot $s): string => $s->captured_on->format('M j'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
