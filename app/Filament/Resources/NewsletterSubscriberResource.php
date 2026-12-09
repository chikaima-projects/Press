<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewsletterSubscriberResource\Pages;
use App\Models\NewsletterSubscriber;
use App\Services\Newsletter\NewsletterSubscriptions;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Newsletter subscribers from newsletter forms (brief §16.5). Sending
 * newsletters is left to a provider; this list is the record of consent.
 */
class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-at-symbol';

    protected static string|\UnitEnum|null $navigationGroup = 'Components';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Subscribers';

    protected static ?string $modelLabel = 'subscriber';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->searchable()->sortable()->copyable()->weight('semibold'),
                TextColumn::make('name')->searchable()->placeholder('—'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => NewsletterSubscriber::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        NewsletterSubscriber::SUBSCRIBED => 'success',
                        NewsletterSubscriber::PENDING => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('form.name')->label('Signed up with')->placeholder('—')->toggleable(),
                TextColumn::make('consented_at')->label('Consent')->since()->dateTimeTooltip()->placeholder('—')
                    ->tooltip(fn (NewsletterSubscriber $record) => $record->consent_text),
                TextColumn::make('created_at')->label('Signed up')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('unsubscribe')
                    ->icon('heroicon-o-no-symbol')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (NewsletterSubscriber $record) => $record->status !== NewsletterSubscriber::UNSUBSCRIBED)
                    ->action(fn (NewsletterSubscriber $record) => app(NewsletterSubscriptions::class)->unsubscribe($record)),
                DeleteAction::make()->modalDescription('Removes this person and their consent record. Use it when they ask for their data to be deleted.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->emptyStateHeading('No subscribers yet')
            ->emptyStateDescription('Add a newsletter form to a page with the Form block.');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSubscribers::route('/'),
        ];
    }
}
