<?php

namespace App\Filament\Pages;

use App\Http\Middleware\LimitTemporaryUploads;
use App\Jobs\ExportWebsite;
use App\Models\Setting;
use App\Models\User;
use App\Services\Portability\ImportException;
use App\Services\Portability\SiteImporter;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Website exports and imports, for super admins. Starter templates are
 * installed from Design › Website type.
 *
 * @property-read Schema $form
 */
class ImportExport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'import-export';

    protected static ?string $title = 'Import and export';

    protected static ?string $navigationLabel = 'Import and export';

    protected string $view = 'filament.pages.import-export';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<string, mixed>|null The last check or import: set only here, never by the browser. */
    #[Locked]
    public ?array $report = null;

    public static function getNavigationGroup(): ?string
    {
        return __('message.system_group');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && Gate::forUser($user)->allows('modify', Setting::class);
    }

    public function mount(): void
    {
        $this->form->fill(['conflicts' => SiteImporter::RENAME, 'design' => false, 'settings' => false]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                FileUpload::make('file')
                    ->label('Export file')
                    ->helperText('A .zip made by Export on any Press by C website. Very large sites import faster with php artisan cms:import.')
                    ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'application/octet-stream'])
                    ->maxSize(LimitTemporaryUploads::IMPORT_MAX_KB)
                    ->storeFiles(false)
                    ->live()
                    ->afterStateUpdated(fn () => $this->report = null)
                    ->required(),
                Radio::make('conflicts')
                    ->label('When a page or post address is already taken')
                    ->options([
                        SiteImporter::RENAME => 'Import it with a new address (about-2)',
                        SiteImporter::SKIP => 'Keep mine and leave the imported one out',
                    ])
                    ->live()
                    ->afterStateUpdated(fn () => $this->report = null)
                    ->required(),
                Toggle::make('design')
                    ->label('Replace the design (theme, header, footer and menus)')
                    ->helperText('The current design stays in Design history. Your custom CSS is kept.')
                    ->live()
                    ->afterStateUpdated(fn () => $this->report = null),
                Toggle::make('settings')
                    ->label('Replace public settings (site name, language, homepage, modules and the privacy banner)')
                    ->live()
                    ->afterStateUpdated(fn () => $this->report = null),
            ]);
    }

    // ---------------------------------------------------------------------
    // Export
    // ---------------------------------------------------------------------

    public function exportAction(): Action
    {
        return Action::make('export')
            ->label('Create export')
            ->icon('heroicon-m-archive-box-arrow-down')
            ->modalHeading('Export this website')
            ->modalDescription('Pages, posts, categories, tags, reusable sections, forms, theme presets, the design and public settings. Never accounts, passwords, API keys, payment settings, form submissions or subscribers.')
            ->modalSubmitActionLabel('Create export')
            ->schema([
                Toggle::make('with_media')->label('Include media files')->helperText('Off: a much smaller file with picture details only.')->default(true),
            ])
            ->action(function (array $data): void {
                ExportWebsite::dispatch($this->user()->getKey(), (bool) $data['with_media']);

                Notification::make()
                    ->success()
                    ->title(config('queue.default') === 'sync' ? 'Export ready' : 'Export started')
                    ->body(config('queue.default') === 'sync' ? 'Download it from the list below.' : 'It appears in the list below when it is ready. Refresh the page to check.')
                    ->send();
            });
    }

    /**
     * @return list<array{name: string, size: int, created: int}>
     */
    public function exports(): array
    {
        $disk = Storage::disk(ExportWebsite::DISK);

        return collect($disk->files(ExportWebsite::DIRECTORY))
            ->map(fn (string $path) => [
                'name' => basename($path),
                'size' => $disk->size($path),
                'created' => $disk->lastModified($path),
                'url' => route('website-exports.download', ['name' => basename($path)]),
            ])
            ->filter(fn (array $file) => preg_match(ExportWebsite::FILE_PATTERN, $file['name']) === 1)
            ->sortByDesc('created')
            ->values()
            ->all();
    }

    public function deleteExport(string $name): void
    {
        abort_unless(self::canAccess() && preg_match(ExportWebsite::FILE_PATTERN, $name) === 1, 404);

        Storage::disk(ExportWebsite::DISK)->delete(ExportWebsite::DIRECTORY.'/'.$name);
        Notification::make()->success()->title('Export deleted')->send();
    }

    // ---------------------------------------------------------------------
    // Import
    // ---------------------------------------------------------------------

    public function checkImport(): void
    {
        $this->runImport(dryRun: true);
    }

    public function importAction(): Action
    {
        return Action::make('import')
            ->label('Import')
            ->icon('heroicon-m-arrow-up-tray')
            ->color('primary')
            ->disabled(fn () => ! ($this->report['ok'] ?? false) || ! ($this->report['dry_run'] ?? false))
            ->requiresConfirmation()
            ->modalHeading('Import this file?')
            ->modalDescription(fn () => $this->data['design'] || $this->data['settings']
                ? 'The content is added, and '.collect(['design' => 'the design', 'settings' => 'public settings'])->filter(fn ($label, $key) => $this->data[$key])->implode(' and ').' will be replaced.'
                : 'The content is added next to yours. Nothing you have is changed.')
            ->modalSubmitActionLabel('Import')
            ->action(fn () => $this->runImport(dryRun: false));
    }

    private function runImport(bool $dryRun): void
    {
        $data = $this->form->getState();
        $file = is_array($data['file']) ? reset($data['file']) : $data['file'];

        if (! $file instanceof TemporaryUploadedFile) {
            Notification::make()->danger()->title('Choose an export file first.')->send();

            return;
        }

        try {
            $this->report = app(SiteImporter::class)->import($this->user(), $file->getRealPath(), [
                'dry_run' => $dryRun,
                'conflicts' => $data['conflicts'],
                'design' => (bool) $data['design'],
                'settings' => (bool) $data['settings'],
            ]);
        } catch (ImportException $e) {
            $this->report = ['ok' => false, 'dry_run' => $dryRun, 'errors' => $e->errors, 'warnings' => [], 'created' => [], 'reused' => [], 'renamed' => [], 'skipped' => []];
        }

        if (! $dryRun && $this->report['ok']) {
            Notification::make()->success()->title('Import finished')->send();
            $this->form->fill(['conflicts' => $data['conflicts'], 'design' => false, 'settings' => false]);
        }
    }

    // ---------------------------------------------------------------------

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
