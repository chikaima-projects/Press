<?php

namespace App\Filament\Resources\ReusableSectionResource\Pages;

use App\Filament\Content\BlockForm;
use App\Filament\Resources\ReusableSectionResource;
use App\Models\User;
use App\Services\Content\ReusableSections;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateReusableSection extends CreateRecord
{
    protected static string $resource = ReusableSectionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $form = app(BlockForm::class);

        try {
            return app(ReusableSections::class)->create($user, (string) $data['name'], $form->fromForm($data['blocks'] ?? []), $data['description'] ?? null);
        } catch (ValidationException $e) {
            throw SectionErrors::forForm($form, $e);
        }
    }

    protected function getRedirectUrl(): string
    {
        return ReusableSectionResource::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Section saved as a draft. Publish it to show it on pages.';
    }
}
