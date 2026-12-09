<?php

namespace App\Filament\Resources\ReusableSectionResource\Pages;

use App\Filament\Content\BlockForm;
use App\Filament\Resources\ReusableSectionResource;
use App\Models\ContentVersion;
use App\Models\ReusableSection;
use App\Models\User;
use App\Services\Content\Exceptions\ContentConflictException;
use App\Services\Content\ReusableSections;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Edit a reusable section's draft, then publish it to every page using it.
 */
class EditReusableSection extends EditRecord
{
    protected static string $resource = ReusableSectionResource::class;

    public int $lockVersion = 0;

    public function getSubheading(): ?string
    {
        $section = $this->section();

        return match (true) {
            ! $section->isLive() => 'Not published yet: pages using it show nothing in its place.',
            $section->hasUnpublishedChanges() => 'You have unpublished changes. Pages still show the live version.',
            default => 'Live since '.$section->published_at?->diffForHumans().'.',
        };
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $section = $this->section();
        $section->loadMissing('draftVersion');
        $this->lockVersion = $section->lock_version;

        return [
            'name' => $section->name,
            'description' => $section->description,
            'blocks' => app(BlockForm::class)->toForm((array) $section->draftVersion?->get('blocks', [])),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $form = app(BlockForm::class);

        try {
            $section = app(ReusableSections::class)->saveDraft(
                $this->actor(),
                $this->section(),
                (string) $data['name'],
                $form->fromForm($data['blocks'] ?? []),
                $this->lockVersion,
                $data['description'] ?? null,
            );
        } catch (ValidationException $e) {
            throw SectionErrors::forForm($form, $e);
        } catch (ContentConflictException $e) {
            Notification::make()->title($e->getMessage())->danger()->persistent()->send();

            throw new Halt;
        }

        $this->lockVersion = $section->lock_version;

        return $section;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Draft saved. Publish to update the pages using it.';
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Save draft');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Preview draft')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(fn () => route('website.section-preview', ['section' => $this->section()]), shouldOpenInNewTab: true),
            Action::make('publish')
                ->icon('heroicon-o-rocket-launch')
                ->requiresConfirmation()
                ->modalHeading('Publish this section?')
                ->modalDescription(fn () => 'Your changes are saved first. Then '.$this->usageSummary().' show the new version.')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    $section = app(ReusableSections::class)->publish($this->actor(), $this->section()->fresh() ?? $this->section(), $this->lockVersion);
                    $this->lockVersion = $section->lock_version;
                    $this->record = $section;

                    Notification::make()->title('Published. Every page using this section now shows it.')->success()->send();
                }),
            ActionGroup::make([
                Action::make('duplicate')
                    ->label('Duplicate')
                    ->icon('heroicon-o-document-duplicate')
                    ->action(function () {
                        $copy = app(ReusableSections::class)->duplicate($this->actor(), $this->section());

                        return redirect(ReusableSectionResource::getUrl('edit', ['record' => $copy]));
                    }),
                Action::make('unpublish')
                    ->icon('heroicon-o-eye-slash')
                    ->visible(fn () => $this->section()->isLive())
                    ->requiresConfirmation()
                    ->modalDescription(fn () => 'Pages using it show nothing in its place until you publish again. Used on: '.$this->usageSummary().'.')
                    ->action(function (): void {
                        app(ReusableSections::class)->unpublish($this->actor(), $this->section());
                        $this->refreshRecord();
                        Notification::make()->title('Section taken off the website')->success()->send();
                    }),
                Action::make('delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Its history is deleted too. A section shown on live pages must be detached there first.')
                    ->action(function () {
                        try {
                            app(ReusableSections::class)->delete($this->actor(), $this->section());
                        } catch (ValidationException $e) {
                            Notification::make()->title('This section is still in use')->body(collect($e->errors())->flatten()->first())->danger()->persistent()->send();

                            return null;
                        }

                        Notification::make()->title('Section deleted')->success()->send();

                        return redirect(ReusableSectionResource::getUrl());
                    }),
            ])->label('More')->icon('heroicon-m-ellipsis-vertical')->button()->color('gray'),
        ];
    }

    public function restoreVersion(int $versionId): void
    {
        $version = ContentVersion::query()->findOrFail($versionId);

        try {
            $section = app(ReusableSections::class)->restore($this->actor(), $this->section(), $version, $this->lockVersion);
        } catch (ContentConflictException $e) {
            Notification::make()->title($e->getMessage())->danger()->persistent()->send();

            return;
        }

        $this->record = $section;
        $this->fillForm();
        Notification::make()->title('Version '.$version->version_number.' restored as the draft')->body('Publish to put it live.')->success()->send();
    }

    /**
     * @return list<array{kind: string, title: string, live: bool, draft: bool, url: string|null}>
     */
    public function usage(): array
    {
        return app(ReusableSections::class)->usage($this->section());
    }

    /**
     * @return Collection<int, ContentVersion>
     */
    public function versions(): Collection
    {
        return $this->section()->versions()->with('creator')->orderByDesc('version_number')->limit(30)->get();
    }

    private function usageSummary(): string
    {
        $live = count(array_filter($this->usage(), fn (array $use) => $use['live']));

        return $live === 0 ? 'no live pages' : $live.' live '.str('place')->plural($live);
    }

    private function refreshRecord(): void
    {
        $this->record = $this->section()->fresh() ?? $this->section();
        $this->lockVersion = $this->section()->lock_version;
    }

    private function section(): ReusableSection
    {
        $record = $this->getRecord();
        abort_unless($record instanceof ReusableSection, 404);

        return $record;
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
