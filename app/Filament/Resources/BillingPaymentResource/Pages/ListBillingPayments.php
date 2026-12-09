<?php

namespace App\Filament\Resources\BillingPaymentResource\Pages;

use App\Filament\Resources\BillingPaymentResource;
use App\Models\BillingPayment;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBillingPayments extends ListRecords
{
    protected static string $resource = BillingPaymentResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'review' => Tab::make('To review')
                ->icon('heroicon-o-inbox-arrow-down')
                ->badge(fn () => BillingPayment::query()->where('status', BillingPayment::SUBMITTED)->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BillingPayment::SUBMITTED)),
            'awaiting' => Tab::make('Awaiting payment')
                ->icon('heroicon-o-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BillingPayment::AWAITING)),
            'all' => Tab::make('All')->icon('heroicon-o-queue-list'),
        ];
    }
}
