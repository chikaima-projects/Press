<?php

namespace App\Filament\Resources\FormResource\Pages;

use App\Services\Forms\FormFields;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Checks the field list with FormFields before a form is saved.
 */
trait ValidatesFormFields
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function validateFields(array $data): array
    {
        try {
            $data['fields'] = FormFields::validate((array) ($data['fields'] ?? []), (string) ($data['kind'] ?? 'contact'));
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first();

            Notification::make()->title('The form could not be saved')->body($message)->danger()->send();

            throw ValidationException::withMessages(['data.fields' => $message]);
        }

        $data['notify_emails'] = array_values(array_unique(array_filter((array) ($data['notify_emails'] ?? []), 'filled'))) ?: null;

        return $data;
    }
}
