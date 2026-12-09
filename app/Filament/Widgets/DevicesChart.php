<?php

namespace App\Filament\Widgets;

use App\Services\Analytics\AnalyticsReport;
use Filament\Widgets\ChartWidget;

class DevicesChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Devices';

    protected ?string $description = 'Last 30 days, unique visitors.';

    protected ?string $maxHeight = '240px';

    protected function getData(): array
    {
        $devices = app(AnalyticsReport::class)->devices(30);
        $labels = ['desktop' => 'Desktop', 'mobile' => 'Mobile', 'tablet' => 'Tablet'];

        return [
            'datasets' => [[
                'data' => array_map(fn ($key) => $devices[$key] ?? 0, array_keys($labels)),
                'backgroundColor' => ['#7c3aed', '#60a5fa', '#10b981'],
                'borderWidth' => 0,
            ]],
            'labels' => array_values($labels),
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
