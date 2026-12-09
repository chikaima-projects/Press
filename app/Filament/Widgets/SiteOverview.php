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

        $publishedDaily = $this->publishedDaily(14);

        // Every tile has the same parts: a value, a one-line coloured note
        // with an icon, and a 14-day (or last-hour) sparkline.
        return [
            Stat::make('Live visitors', number_format($live))
                ->description('In the last '.config('cms.analytics.live_minutes', 5).' minutes')
                ->descriptionIcon(Heroicon::Signal)
                ->color('success')
                ->chart(array_map(floatval(...), $report->lastHour())),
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
                ->color($inReview > 0 ? 'warning' : 'info')
                ->chart($publishedDaily),
        ];
    }

    /**
     * Live pages and posts at the end of each of the last $days days.
     *
     * @return list<float>
     */
    private function publishedDaily(int $days): array
    {
        $dates = collect([Page::class, Post::class])
            ->flatMap(fn (string $model) => $model::query()->live()->whereNotNull('first_published_at')->pluck('first_published_at'))
            ->map(fn ($date) => CarbonImmutable::parse($date));

        return collect(range($days - 1, 0))
            ->map(fn (int $ago) => (float) $dates->filter(fn (CarbonImmutable $date) => $date->lte(CarbonImmutable::today()->subDays($ago)->endOfDay()))->count())
            ->values()
            ->all();
    }

    /** Compared with the same time yesterday. */
    private function change(int $now, int $before): string
    {
        if ($before === 0) {
            return $now === 0 ? 'No visits yet today' : 'Up from none yesterday';
        }

        $percent = (int) round(($now - $before) / $before * 100);

        return ($percent >= 0 ? "{$percent}% up" : abs($percent).'% down').' on yesterday';
    }
}
