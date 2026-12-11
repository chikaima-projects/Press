<?php

namespace App\Blocks;

use Illuminate\Validation\Rule;

/**
 * Shared presentation controls. Values are design-system tokens; no block
 * accepts raw CSS.
 *
 * "anchor" and "css_class" are identity controls: hooks for links and the
 * site's custom CSS. Every block that renders its own element gets them
 * (see BlockType::settingControls()).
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

    public const IDENTITY = ['anchor', 'css_class'];

    /** An HTML id: lowercase, starts with a letter, usable as #id in links and CSS. */
    public const ID_PATTERN = '/^[a-z][a-z0-9-]*$/';

    /** One or more CSS class names separated by spaces, e.g. "promo dark-card". */
    public const CLASS_PATTERN = '/^-?[A-Za-z_][A-Za-z0-9_-]*(?: -?[A-Za-z_][A-Za-z0-9_-]*)*$/';

    /**
     * @return list<string>
     */
    public static function idRules(): array
    {
        return ['nullable', 'string', 'max:64', 'regex:'.self::ID_PATTERN];
    }

    /**
     * @return list<string>
     */
    public static function classRules(): array
    {
        return ['nullable', 'string', 'max:200', 'regex:'.self::CLASS_PATTERN];
    }

    /**
     * Collapse whitespace so "  a   b " is stored as "a b".
     */
    public static function normalizeClasses(mixed $value): mixed
    {
        return is_string($value) ? trim((string) preg_replace('/\s+/', ' ', $value)) : $value;
    }

    /**
     * @param  list<string>  $controls
     * @return array<string, mixed>
     */
    public static function rules(array $controls): array
    {
        $rules = [];

        foreach ($controls as $control) {
            $rules[$control] = match ($control) {
                'anchor' => self::idRules(),
                'css_class' => self::classRules(),
                default => ['nullable', Rule::in(self::OPTIONS[$control])],
            };
        }

        return $rules;
    }
}
