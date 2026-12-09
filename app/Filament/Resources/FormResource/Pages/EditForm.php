<?php

namespace App\Filament\Resources\FormResource\Pages;

use App\Filament\Resources\FormResource;
use App\Models\Form;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;

class EditForm extends EditRecord
{
    use ValidatesFormFields;

    protected static string $resource = FormResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // The repeater keys its items; each field keeps its own stable key inside.
        $data['fields'] = collect((array) ($data['fields'] ?? []))->keyBy(fn () => (string) Str::uuid())->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->validateFields($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->modalDescription('Its submissions are kept. Pages using this form stop showing it.'),
        ];
    }

    public function getSubheading(): ?string
    {
        $form = $this->getRecord();

        return $form instanceof Form ? 'Version '.$form->version.' · '.$form->submissions()->count().' submissions' : null;
    }
}
