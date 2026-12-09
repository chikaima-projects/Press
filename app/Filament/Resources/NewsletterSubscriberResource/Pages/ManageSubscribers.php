<?php

namespace App\Filament\Resources\NewsletterSubscriberResource\Pages;

use App\Filament\Resources\NewsletterSubscriberResource;
use App\Models\NewsletterSubscriber;
use App\Services\Forms\SubmissionExport;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageSubscribers extends ManageRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export as CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => response()->streamDownload(function () {
                    $out = fopen('php://output', 'w');

                    if ($out === false) {
                        return;
                    }

                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['Email', 'Name', 'Status', 'Signed up', 'Confirmed', 'Consent', 'Consent given'], escape: '');

                    foreach ($this->getFilteredSortedTableQuery()?->lazy() ?? [] as $subscriber) {
                        if (! $subscriber instanceof NewsletterSubscriber) {
                            continue;
                        }

                        fputcsv($out, array_map(SubmissionExport::safe(...), [
                            $subscriber->email,
                            (string) $subscriber->name,
                            NewsletterSubscriber::STATUSES[$subscriber->status] ?? $subscriber->status,
                            (string) $subscriber->created_at?->toDateTimeString(),
                            (string) $subscriber->confirmed_at?->toDateTimeString(),
                            (string) $subscriber->consent_text,
                            (string) $subscriber->consented_at?->toDateTimeString(),
                        ]), escape: '');
                    }

                    fclose($out);
                }, 'newsletter-subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8'])),
        ];
    }

    public function getTabs(): array
    {
        return [
            'subscribed' => Tab::make('Subscribed')
                ->badge(fn () => NewsletterSubscriber::query()->where('status', NewsletterSubscriber::SUBSCRIBED)->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', NewsletterSubscriber::SUBSCRIBED)),
            'pending' => Tab::make('Waiting to confirm')->modifyQueryUsing(fn (Builder $query) => $query->where('status', NewsletterSubscriber::PENDING)),
            'unsubscribed' => Tab::make('Unsubscribed')->modifyQueryUsing(fn (Builder $query) => $query->where('status', NewsletterSubscriber::UNSUBSCRIBED)),
            'all' => Tab::make('All'),
        ];
    }
}
