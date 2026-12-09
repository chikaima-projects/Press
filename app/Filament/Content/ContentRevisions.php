<?php

namespace App\Filament\Content;

use App\Models\ContentVersion;
use App\Models\VersionedModel;
use App\Services\Content\ContentDraftService;
use App\Services\Content\Exceptions\ContentConflictException;
use App\Services\Content\PreviewTokenService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Revision history of one page or post. Restoring copies an old version
 * into a new draft; the live site does not change until it is published.
 */
abstract class ContentRevisions extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected string $view = 'filament.content.revisions';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(Gate::allows('update', $this->record), 403);
    }

    public function getTitle(): string
    {
        return 'History: '.$this->versioned()->draft_title;
    }

    public function getBreadcrumb(): string
    {
        return 'History';
    }

    public function table(Table $table): Table
    {
        $content = $this->versioned();

        return $table
            ->query(ContentVersion::query()
                ->where('versionable_type', $content->getMorphClass())
                ->where('versionable_id', $content->getKey())
                ->with('creator'))
            ->defaultSort('version_number', 'desc')
            ->columns([
                TextColumn::make('version_number')->label('Version')->prefix('#'),
                TextColumn::make('badges')
                    ->label('')
                    ->badge()
                    ->state(fn (ContentVersion $version) => array_values(array_filter([
                        $version->id === $this->versioned()->published_version_id ? 'Live' : null,
                        $version->id === $this->versioned()->draft_version_id ? 'Current draft' : null,
                        $version->id === $this->versioned()->scheduled_version_id ? 'Scheduled' : null,
                    ])))
                    ->color(fn (string $state) => match ($state) {
                        'Live' => 'success',
                        'Scheduled' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('title')->state(fn (ContentVersion $version) => $version->get('title'))->label('Title'),
                TextColumn::make('change_description')->label('Change')->placeholder('Edited')->wrap(),
                TextColumn::make('creator.name')->label('By')->placeholder('System'),
                TextColumn::make('created_at')->label('Saved')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('preview')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->action(function (ContentVersion $version): void {
                        ['token' => $token] = app(PreviewTokenService::class)->create(Auth::user(), $this->versioned(), $version);
                        $this->js('window.open('.json_encode(route('website.preview', ['token' => $token])).", '_blank', 'noopener')");
                    }),
                Action::make('restore')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->hidden(fn (ContentVersion $version) => $version->id === $this->versioned()->draft_version_id)
                    ->requiresConfirmation()
                    ->modalHeading(fn (ContentVersion $version) => "Restore version {$version->version_number}?")
                    ->modalDescription('Its content becomes the new draft. The live site does not change until you publish.')
                    ->action(function (ContentVersion $version): void {
                        $content = $this->versioned()->fresh();

                        try {
                            app(ContentDraftService::class)->restoreRevision(Auth::user(), $content, $version, $content->lock_version);
                        } catch (ValidationException $e) {
                            Notification::make()->title('This version cannot be restored as it is')
                                ->body(implode(' ', array_slice(array_merge(...array_values($e->errors())), 0, 3)))
                                ->danger()->send();

                            return;
                        } catch (ContentConflictException) {
                            Notification::make()->title('The content changed meanwhile. Try again.')->danger()->send();

                            return;
                        }

                        $this->record = $content->fresh();
                        Notification::make()->title("Version {$version->version_number} restored as the draft")->success()->send();
                    }),
            ]);
    }

    private function versioned(): VersionedModel
    {
        /** @var VersionedModel */
        return $this->getRecord();
    }
}
