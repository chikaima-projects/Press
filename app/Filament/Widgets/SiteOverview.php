<?php

namespace App\Filament\Widgets;

use App\Enums\DraftStatus;
use App\Models\Page;
use App\Models\Post;
use App\Services\Analytics\AnalyticsReport;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Str;

/**
 * Live visitors, today's traffic and published content. Refreshes every
 * 15 seconds so "live" stays live.
 */
class SiteOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '15s';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $report = app(AnalyticsReport::class);
        $today = CarbonImmutable::today();
        $now = CarbonImmutable::now();
        $todayTotals = $report->totals($today, $now);
        $yesterday = $report->totals($today->subDay(), $now->subDay());
        $daily = $report->daily(14);

        $live = $report->liveVisitors();
        $pages = Page::query()->live()->count();
        $posts = Post::query()->live()->count();
        $inReview = Page::query()->where('draft_status', DraftStatus::InReview)->count() + Post::query()->where('draft_status', DraftStatus::InReview)->count();

        return [
            Stat::make('Live visitors', number_format($live))
                ->description('On the site in the last '.config('cms.analytics.live_minutes', 5).' minutes')
                ->descriptionIcon(Heroicon::Signal)
                ->color($live > 0 ? 'success' : 'gray'),
            Stat::make('Visitors today', number_format($todayTotals['visitors']))
                ->description($this->change($todayTotals['visitors'], $yesterday['visitors']))
                ->descriptionIcon($todayTotals['visitors'] >= $yesterday['visitors'] ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->color($todayTotals['visitors'] >= $yesterday['visitors'] ? 'success' : 'danger')
                ->chart(array_map(floatval(...), $daily['visitors'])),
            Stat::make('Page views today', number_format($todayTotals['views']))
                ->description($this->change($todayTotals['views'], $yesterday['views']))
                ->descriptionIcon($todayTotals['views'] >= $yesterday['views'] ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->color('primary')
                ->chart(array_map(floatval(...), $daily['views'])),
            Stat::make('Published', number_format($pages + $posts))
                ->description($pages.' '.Str::plural('page', $pages).' · '.$posts.' '.Str::plural('post', $posts).($inReview > 0 ? " · {$inReview} awaiting review" : ''))
                ->descriptionIcon(Heroicon::DocumentCheck)
                ->color($inReview > 0 ? 'warning' : 'gray'),
        ];
    }

    /** Compared with the same time yesterday. */
    private function change(int $now, int $before): string
    {
        if ($before === 0) {
            return $now === 0 ? 'No visits yet today' : 'Up from none at this time yesterday';
        }

        $percent = (int) round(($now - $before) / $before * 100);

        return ($percent >= 0 ? "{$percent}% more" : abs($percent).'% fewer').' than this time yesterday';
    }
}
