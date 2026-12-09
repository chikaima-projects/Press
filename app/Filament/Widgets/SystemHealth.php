<?php

namespace App\Filament\Widgets;

use App\Models\Setting;
use App\Services\Operations\HealthChecks;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

/**
 * Database, cache, storage, scheduler, queue and SSR at a glance, for the
 * people who look after the server. Loaded after the page so a slow check
 * never holds up the dashboard.
 */
class SystemHealth extends Widget
{
    protected static ?int $sort = 90;

    protected static bool $isLazy = true;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.system-health';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::forUser($user)->allows('modify', Setting::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['checks' => app(HealthChecks::class)->run()];
    }
}
