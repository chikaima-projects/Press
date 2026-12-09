<?php

namespace App\Services\Analytics;

use App\Models\PageView;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-side queries for the admin dashboard.
 */
class AnalyticsReport
{
    public function liveVisitors(): int
    {
        return PageView::query()
            ->where('created_at', '>=', now()->subMinutes((int) config('cms.analytics.live_minutes', 5)))
            ->distinct()
            ->count('visitor');
    }

    /**
     * Unique visitors per 5-minute slot over the last hour, oldest first,
     * for the live visitors sparkline.
     *
     * @return list<int>
     */
    public function lastHour(int $slotMinutes = 5): array
    {
        $slots = intdiv(60, $slotMinutes);
        $start = now()->subMinutes($slots * $slotMinutes);
        $counts = array_fill(0, $slots, []);

        PageView::query()
            ->where('created_at', '>=', $start)
            ->select(['visitor', 'created_at'])
            ->orderBy('id')
            ->lazy(2000)
            ->each(function (PageView $view) use (&$counts, $start, $slotMinutes, $slots): void {
                $slot = min($slots - 1, intdiv((int) $start->diffInMinutes($view->created_at), $slotMinutes));
                $counts[$slot][$view->visitor] = true;
            });

        return array_map('count', $counts);
    }

    /**
     * @return array{views: int, visitors: int}
     */
    public function totals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $query = PageView::query()->whereBetween('created_at', [$from, $to]);

        return ['views' => (clone $query)->count(), 'visitors' => (clone $query)->distinct()->count('visitor')];
    }

    /**
     * Views and visitors per day, oldest first, with empty days filled in.
     *
     * @return array{labels: list<string>, views: list<int>, visitors: list<int>}
     */
    public function daily(int $days): array
    {
        $start = CarbonImmutable::today()->subDays($days - 1);
        $day = $this->dayExpression();

        $rows = PageView::query()
            ->where('created_at', '>=', $start)
            ->selectRaw("{$day} as day, count(*) as views, count(distinct visitor) as visitors")
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $result = ['labels' => [], 'views' => [], 'visitors' => []];

        for ($i = 0; $i < $days; $i++) {
            $date = $start->addDays($i);
            $row = $rows->get($date->toDateString());
            $result['labels'][] = $date->format($days > 31 ? 'j M' : 'D j');
            $result['views'][] = (int) ($row->views ?? 0);
            $result['visitors'][] = (int) ($row->visitors ?? 0);
        }

        return $result;
    }

    /**
     * @return Collection<int, object{path: string, views: int, visitors: int}>
     */
    public function topPages(int $days, int $limit = 8): Collection
    {
        /** @var Collection<int, object{path: string, views: int, visitors: int}> */
        return DB::table('page_views')
            ->where('created_at', '>=', CarbonImmutable::today()->subDays($days - 1))
            ->selectRaw('path, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit($limit)
            ->get();
    }

    /**
     * Visitors by referring site; visits without a referrer are "Direct".
     *
     * @return array<string, int>
     */
    public function sources(int $days, int $limit = 6): array
    {
        $rows = DB::table('page_views')
            ->where('created_at', '>=', CarbonImmutable::today()->subDays($days - 1))
            ->selectRaw('referrer_host, count(distinct visitor) as visitors')
            ->groupBy('referrer_host')
            ->orderByDesc('visitors')
            ->get();

        $sources = [];

        foreach ($rows as $index => $row) {
            $name = $row->referrer_host ?? 'Direct';
            $key = $index < $limit ? $name : 'Other';
            $sources[$key] = ($sources[$key] ?? 0) + (int) $row->visitors;
        }

        return $sources;
    }

    /**
     * @return array<string, int>
     */
    public function devices(int $days): array
    {
        return DB::table('page_views')
            ->where('created_at', '>=', CarbonImmutable::today()->subDays($days - 1))
            ->selectRaw('device, count(distinct visitor) as visitors')
            ->groupBy('device')
            ->pluck('visitors', 'device')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    public function prune(): int
    {
        return PageView::query()
            ->where('created_at', '<', now()->subDays(max(1, (int) config('cms.analytics.retention_days', 395))))
            ->delete();
    }

    private function dayExpression(): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m-%d', created_at)",
            'pgsql' => "to_char(created_at, 'YYYY-MM-DD')",
            default => "DATE_FORMAT(created_at, '%Y-%m-%d')",
        };
    }
}
