<?php

namespace App\Filament\Widgets;

use App\Services\Analytics\AnalyticsReport;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TopPages extends TableWidget
{
    protected static ?int $sort = 5;

    protected static ?string $heading = 'Top pages';

    public function table(Table $table): Table
    {
        return $table
            ->description('Last 7 days.')
            ->records(fn () => app(AnalyticsReport::class)->topPages(7)
                ->mapWithKeys(fn ($row) => [$row->path => ['path' => $row->path, 'views' => (int) $row->views, 'visitors' => (int) $row->visitors]])
                ->all())
            ->columns([
                TextColumn::make('path')->label('Page')->url(fn (array $record) => url($record['path']), shouldOpenInNewTab: true)->weight('medium')->limit(48),
                TextColumn::make('visitors')->label('Visitors')->numeric()->alignEnd(),
                TextColumn::make('views')->label('Views')->numeric()->alignEnd(),
            ])
            ->paginated(false)
            ->emptyStateHeading('No visits yet')
            ->emptyStateDescription('Page views appear here as soon as people visit the website.')
            ->emptyStateIcon('heroicon-o-chart-bar');
    }
}
