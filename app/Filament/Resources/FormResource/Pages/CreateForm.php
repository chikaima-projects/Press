<?php

namespace App\Filament\Resources\FormResource\Pages;

use App\Filament\Resources\FormResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateForm extends CreateRecord
{
    use ValidatesFormFields;

    protected static string $resource = FormResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->validateFields($data);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $form = static::getModel()::make($data);
        $form->forceFill(['created_by' => Auth::id()])->save();

        return $form;
    }

    protected function getRedirectUrl(): string
    {
        return FormResource::getUrl('index');
    }
}
