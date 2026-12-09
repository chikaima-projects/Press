<?php

namespace App\Filament\Resources\ReusableSectionResource\Pages;

use App\Filament\Content\BlockForm;
use Illuminate\Validation\ValidationException;

/**
 * Block errors from the service, moved onto the form's fields.
 */
final class SectionErrors
{
    public static function forForm(BlockForm $form, ValidationException $e): ValidationException
    {
        $errors = [];

        foreach ($form->mapErrors($e->errors()) as $key => $messages) {
            $errors[str_starts_with($key, 'data.') ? $key : "data.{$key}"] = $messages;
        }

        return ValidationException::withMessages($errors);
    }
}
