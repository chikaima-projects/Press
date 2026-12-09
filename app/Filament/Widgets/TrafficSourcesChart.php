<?php

namespace App\Filament\Widgets;

use App\Services\Analytics\AnalyticsReport;
use Filament\Widgets\ChartWidget;

class TrafficSourcesChart extends ChartWidget
{
    public const COLORS = ['#7c3aed', '#60a5fa', '#10b981', '#f59e0b', '#f43f5e', '#06b6d4', '#94a3b8'];

    protected static ?int $sort = 3;

    protected ?string $heading = 'Where visitors come from';

    protected ?string $description = 'Last 30 days, by referring site.';

    protected ?string $maxHeight = '240px';

    protected function getData(): array
    {
        $sources = app(AnalyticsReport::class)->sources(30);

        return [
            'datasets' => [[
                'data' => array_values($sources),
                'backgroundColor' => array_slice(self::COLORS, 0, count($sources)),
                'borderWidth' => 0,
            ]],
            'labels' => array_keys($sources),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '68%',
            'plugins' => ['legend' => ['position' => 'right', 'labels' => ['usePointStyle' => true]]],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
