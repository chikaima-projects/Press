<?php

namespace App\Filament\Widgets;

use App\Models\CustomerSubscription;
use App\Services\Billing\PaymentGateways;
use App\Support\Features;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;

class BillingOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 7;

    protected ?string $heading = 'Subscriptions';

    public static function canView(): bool
    {
        return Features::billing() && (bool) Auth::user()?->can('viewAny', CustomerSubscription::class);
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $active = CustomerSubscription::query()->active();
        $paid = (clone $active)->where('amount', '>', 0)->get(['amount', 'interval']);
        $monthly = $paid->sum(fn (CustomerSubscription $s) => $s->interval === 'annually' ? $s->amount / 12 : $s->amount);
        $currency = app(PaymentGateways::class)->currency();
        $newThisMonth = CustomerSubscription::query()->where('created_at', '>=', now()->startOfMonth())->count();
        $cancelled = CustomerSubscription::query()->where('canceled_at', '>=', now()->subDays(30))->count();

        return [
            Stat::make('Active subscriptions', number_format((clone $active)->count()))
                ->description("{$paid->count()} paying · {$newThisMonth} new this month")
                ->descriptionIcon(Heroicon::UserGroup)
                ->color('primary'),
            Stat::make('Monthly recurring revenue', Number::currency($monthly / 100, $currency))
                ->description('Annual plans counted per month')
                ->descriptionIcon(Heroicon::Banknotes)
                ->color('success'),
            Stat::make('Cancelled (30 days)', number_format($cancelled))
                ->descriptionIcon(Heroicon::ArrowUturnLeft)
                ->description('Including those ending at period end')
                ->color($cancelled > 0 ? 'danger' : 'gray'),
        ];
    }
}
