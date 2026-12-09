<?php

namespace App\Services\Forms;

use App\Models\Form;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The fields a form may have and the rules a visitor's answers must pass.
 * Fields are plain data from a fixed list of types: there is no custom
 * logic, script or webhook a form can run.
 */
final class FormFields
{
    public const TYPES = [
        'text' => 'Text',
        'email' => 'Email',
        'tel' => 'Telephone',
        'textarea' => 'Paragraph',
        'select' => 'Dropdown',
        'checkbox' => 'Checkbox',
        'consent' => 'Consent checkbox',
    ];

    public const MAX_FIELDS = 20;

    public const MAX_OPTIONS = 30;

    /** Longest answer per field type, in characters. */
    public const MAX_LENGTH = ['text' => 255, 'email' => 254, 'tel' => 40, 'textarea' => 5000, 'select' => 120];

    /**
     * Check a form definition and return its fields in stored form.
     *
     * @param  array<int|string, mixed>  $fields
     * @return list<array{key: string, type: string, label: string, required: bool, placeholder: string|null, help: string|null, options: list<string>}>
     *
     * @throws ValidationException
     */
    public static function validate(array $fields, string $kind): array
    {
        $fields = array_values(array_filter($fields, 'is_array'));

        $validator = Validator::make(['fields' => $fields], [
            'fields' => ['required', 'array', 'min:1', 'max:'.self::MAX_FIELDS],
            'fields.*.key' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{0,39}$/', 'distinct'],
            'fields.*.type' => ['required', Rule::in(array_keys(self::TYPES))],
            'fields.*.label' => ['required', 'string', 'max:300'],
            'fields.*.required' => ['boolean'],
            'fields.*.placeholder' => ['nullable', 'string', 'max:120'],
            'fields.*.help' => ['nullable', 'string', 'max:300'],
            'fields.*.options' => ['nullable', 'array', 'max:'.self::MAX_OPTIONS],
            'fields.*.options.*' => ['string', 'max:120'],
        ], [], ['fields.*.label' => 'label', 'fields.*.key' => 'field key']);

        $validator->after(function ($validator) use ($fields, $kind): void {
            foreach ($fields as $i => $field) {
                if (($field['type'] ?? null) === 'select' && array_filter((array) ($field['options'] ?? []), 'filled') === []) {
                    $validator->errors()->add("fields.{$i}.options", 'Add at least one choice to a dropdown.');
                }
            }

            if ($kind === 'newsletter' && ! in_array('email', array_column($fields, 'type'), true)) {
                $validator->errors()->add('fields', 'A newsletter form needs an email field.');
            }

            if ($kind === 'newsletter' && ! in_array('consent', array_column($fields, 'type'), true)) {
                $validator->errors()->add('fields', 'A newsletter form needs a consent checkbox, so people agree to receive emails.');
            }
        });

        $validator->validate();

        return array_map(fn (array $field): array => [
            'key' => $field['key'],
            'type' => $field['type'],
            'label' => trim($field['label']),
            // A consent box only means something when it must be ticked.
            'required' => $field['type'] === 'consent' || (bool) ($field['required'] ?? false),
            'placeholder' => filled($field['placeholder'] ?? null) ? trim($field['placeholder']) : null,
            'help' => filled($field['help'] ?? null) ? trim($field['help']) : null,
            'options' => $field['type'] === 'select' ? array_values(array_unique(array_map('trim', array_filter((array) $field['options'], 'filled')))) : [],
        ], $fields);
    }

    /**
     * A new field key, stable for the life of the field.
     */
    public static function newKey(): string
    {
        return 'f_'.Str::lower(Str::random(8));
    }

    /**
     * Validation rules for answers, keyed "fields.{key}".
     *
     * @return array<string, list<mixed>>
     */
    public static function answerRules(Form $form): array
    {
        $rules = ['fields' => ['array']];

        foreach ($form->fields as $field) {
            $required = $field['required'] ? 'required' : 'nullable';

            $rules['fields.'.$field['key']] = match ($field['type']) {
                'email' => [$required, 'string', 'email:rfc', 'max:'.self::MAX_LENGTH['email']],
                'tel' => [$required, 'string', 'max:'.self::MAX_LENGTH['tel'], 'regex:/^[0-9+().\-\s]{5,40}$/'],
                'textarea' => [$required, 'string', 'max:'.self::MAX_LENGTH['textarea']],
                'select' => [$required, 'string', Rule::in($field['options'])],
                'checkbox' => $field['required'] ? ['accepted'] : ['nullable', 'boolean'],
                'consent' => ['accepted'],
                default => [$required, 'string', 'max:'.self::MAX_LENGTH['text']],
            };
        }

        return $rules;
    }

    /**
     * Readable names for error messages ("The Your email field…").
     *
     * @return array<string, string>
     */
    public static function answerAttributes(Form $form): array
    {
        $names = [];

        foreach ($form->fields as $field) {
            $names['fields.'.$field['key']] = Str::limit($field['label'], 60);
        }

        return $names;
    }

    /**
     * Answers in stored form: trimmed text, real booleans, nothing extra.
     *
     * @param  array<string, mixed>  $answers  Validated answers.
     * @return array<string, string|bool|null>
     */
    public static function clean(Form $form, array $answers): array
    {
        $clean = [];

        foreach ($form->fields as $field) {
            $value = $answers[$field['key']] ?? null;

            $clean[$field['key']] = in_array($field['type'], ['checkbox', 'consent'], true)
                ? filter_var($value, FILTER_VALIDATE_BOOLEAN)
                : (filled($value) ? trim((string) $value) : null);
        }

        return $clean;
    }

    /**
     * The field list kept with a submission: enough to show and export it.
     *
     * @return list<array{key: string, label: string, type: string}>
     */
    public static function snapshot(Form $form): array
    {
        return array_map(fn (array $field) => ['key' => $field['key'], 'label' => $field['label'], 'type' => $field['type']], $form->fields);
    }
}
