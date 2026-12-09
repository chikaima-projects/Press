<?php

namespace App\Blocks;

use Illuminate\Validation\Rule;

/**
 * Shared presentation controls. Values are design-system tokens; no block
 * accepts raw CSS.
 */
final class BlockControls
{
    public const OPTIONS = [
        'alignment' => ['left', 'center', 'right'],
        'background' => ['none', 'surface', 'muted', 'primary', 'secondary', 'accent', 'dark'],
        'text_color' => ['default', 'muted', 'primary', 'inverse'],
        'padding' => ['none', 'sm', 'md', 'lg', 'xl'],
        'width' => ['narrow', 'default', 'wide', 'full'],
        'visibility' => ['all', 'desktop', 'mobile', 'hidden'],
    ];

    /**
     * @param  list<string>  $controls
     * @return array<string, mixed>
     */
    public static function rules(array $controls): array
    {
        $rules = [];

        foreach ($controls as $control) {
            $rules[$control] = $control === 'anchor'
                ? ['nullable', 'string', 'max:64', 'regex:/^[a-z][a-z0-9-]*$/']
                : ['nullable', Rule::in(self::OPTIONS[$control])];
        }

        return $rules;
    }
}
