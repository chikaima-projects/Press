<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ErrorPageResource\Pages;
use App\Models\ErrorPage;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * The website's error pages (404, 403 ...). One per status, made with
 * default text; editors change the words and button, but cannot add or
 * delete them.
 */
class ErrorPageResource extends Resource
{
    protected static ?string $model = ErrorPage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static string|\UnitEnum|null $navigationGroup = 'Components';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Error pages';

    protected static ?string $modelLabel = 'error page';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->schema([
            TextInput::make('heading')
                ->required()
                ->maxLength(120),
            Textarea::make('message')
                ->required()
                ->rows(3)
                ->maxLength(500),
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                TextInput::make('button_label')
                    ->label('Button text')
                    ->maxLength(60)
                    ->helperText('Leave empty for no button.'),
                TextInput::make('button_url')
                    ->label('Button link')
                    ->placeholder('/ or /contact')
                    ->maxLength(255)
                    ->requiredWith('button_label')
                    // An address on this site, a section, or a full web address: never javascript: and the like.
                    ->regex('#^(/(?!/)|\#|https?://)\S*$#i')
                    ->validationMessages(['regex' => 'Use an address such as /contact or https://example.com.']),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->label('Error')
                    ->badge()
                    ->color(fn (int $state) => match ($state) {
                        404 => 'warning',
                        403 => 'danger',
                        429 => 'info',
                        503 => 'gray',
                        default => 'danger',
                    })
                    ->description(fn (ErrorPage $record) => ErrorPage::purpose($record->status), position: 'below')
                    ->sortable(),
                TextColumn::make('heading')
                    ->weight('semibold')
                    ->description(fn (ErrorPage $record) => str($record->message)->limit(90)->toString())
                    ->wrap(),
                TextColumn::make('button_label')
                    ->label('Button')
                    ->placeholder('None')
                    ->description(fn (ErrorPage $record) => $record->button_label ? $record->button_url : null),
                TextColumn::make('text')
                    ->state(fn (ErrorPage $record) => $record->isDefault() ? 'Default' : 'Edited')
                    ->badge()
                    ->color(fn (string $state) => $state === 'Edited' ? 'success' : 'gray'),
                TextColumn::make('updated_at')->label('Changed')->since(),
            ])
            ->defaultSort('status')
            ->paginated(false)
            ->recordActions([
                EditAction::make()
                    ->modalHeading(fn (ErrorPage $record) => 'Edit the '.$record->status.' page: '.ErrorPage::purpose($record->status))
                    ->modalWidth('lg')
                    ->mutateDataUsing(fn (array $data) => [...$data, 'updated_by' => Auth::id()]),
                Action::make('restoreDefaults')
                    ->label('Use default text')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (ErrorPage $record) => ! $record->isDefault() && Auth::user()?->can('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Put the default text back?')
                    ->modalDescription('Your wording for this page is replaced.')
                    ->action(function (ErrorPage $record): void {
                        $record->restoreDefaults(Auth::user());
                        Notification::make()->title('Default text restored')->success()->send();
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageErrorPages::route('/'),
        ];
    }
}
