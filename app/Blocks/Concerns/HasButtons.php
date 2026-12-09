<?php

namespace App\Blocks\Concerns;

use App\Support\SafeUrl;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Validation rules for a list of call-to-action buttons.
 */
trait HasButtons
{
    public const BUTTON_STYLES = ['primary', 'secondary', 'outline'];

    /**
     * @return array<string, mixed>
     */
    protected function buttonRules(string $field = 'buttons', int $max = 2, int $min = 0): array
    {
        return [
            $field => ['present', 'array', 'list', "min:{$min}", "max:{$max}"],
            "{$field}.*" => ['array:label,url,style'],
            "{$field}.*.label" => ['required', 'string', 'max:60'],
            "{$field}.*.url" => ['required', 'string', self::safeUrlRule()],
            "{$field}.*.style" => ['required', Rule::in(self::BUTTON_STYLES)],
        ];
    }

    public static function safeUrlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! SafeUrl::isSafe($value)) {
                $fail('The :attribute must be a safe http(s), mailto:, tel:, relative or #anchor link.');
            }
        };
    }
}
