<?php

namespace App\Filament\Resources\BillingPaymentResource\Pages;

use App\Filament\Resources\BillingPaymentResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewBillingPayment extends ViewRecord
{
    protected static string $resource = BillingPaymentResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            BillingPaymentResource::rejectAction()->color('gray'),
            BillingPaymentResource::confirmAction(),
        ];
    }
}
