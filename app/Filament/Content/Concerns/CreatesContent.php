<?php

namespace App\Filament\Content\Concerns;

use App\Filament\Content\ContentEditor;
use App\Models\VersionedModel;
use App\Services\Content\ContentDraftService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Create page for versioned content: the first draft is created through
 * ContentDraftService, never by filling the model directly.
 */
trait CreatesContent
{
    protected function handleRecordCreation(array $data): Model
    {
        /** @var class-string<VersionedModel> $class */
        $class = static::getModel();
        $editor = new ContentEditor;

        try {
            $content = app(ContentDraftService::class)->create(Auth::user(), $class, $editor->toInput($class, $data));
            $editor->syncPlans($content, $data);
            $editor->syncComments($content, $data);

            return $content;
        } catch (ValidationException $e) {
            throw $editor->formException($e);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draft created';
    }
}
