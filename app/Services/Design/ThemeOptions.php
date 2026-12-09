<?php

namespace App\Services\Design;

/**
 * Every value a theme may hold. Administrators choose from these lists; the
 * CSS they turn into is fixed here, so no theme value is ever written into a
 * stylesheet as entered.
 */
final class ThemeOptions
{
    public const COLORS = [
        'primary' => 'Primary',
        'secondary' => 'Secondary',
        'accent' => 'Accent',
        'background' => 'Background',
        'surface' => 'Surface',
        'text' => 'Text',
        'text_muted' => 'Muted text',
        'border' => 'Border',
        'success' => 'Success',
        'warning' => 'Warning',
        'error' => 'Error',
    ];

    /** Self-hosted (bundled) fonts and system font stacks. No remote fonts. */
    public const FONTS = [
        'instrument_sans' => ['label' => 'Instrument Sans', 'stack' => "'Instrument Sans Variable', ui-sans-serif, system-ui, sans-serif"],
        'inter' => ['label' => 'Inter', 'stack' => "'Inter Variable', ui-sans-serif, system-ui, sans-serif"],
        'space_grotesk' => ['label' => 'Space Grotesk', 'stack' => "'Space Grotesk Variable', ui-sans-serif, system-ui, sans-serif"],
        'fraunces' => ['label' => 'Fraunces (serif)', 'stack' => "'Fraunces Variable', ui-serif, Georgia, serif"],
        'source_serif' => ['label' => 'Source Serif (serif)', 'stack' => "'Source Serif 4 Variable', ui-serif, Georgia, serif"],
        'system_sans' => ['label' => 'System sans-serif', 'stack' => 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'],
        'system_serif' => ['label' => 'System serif', 'stack' => 'ui-serif, Charter, "Bitstream Charter", Georgia, Cambria, serif'],
    ];

    public const BASE_SIZE = ['sm' => '93.75%', 'md' => '100%', 'lg' => '106.25%'];

    /**
     * Heading sizes (rem) for Tailwind's text-xl … text-7xl, per scale.
     *
     * @var array<string, array<string, float>>
     */
    public const SCALE = [
        'compact' => ['xl' => 1.2, '2xl' => 1.4, '3xl' => 1.7, '4xl' => 2.0, '5xl' => 2.5, '6xl' => 3.0, '7xl' => 3.5],
        'default' => ['xl' => 1.25, '2xl' => 1.5, '3xl' => 1.875, '4xl' => 2.25, '5xl' => 3.0, '6xl' => 3.75, '7xl' => 4.5],
        'dramatic' => ['xl' => 1.3, '2xl' => 1.65, '3xl' => 2.1, '4xl' => 2.65, '5xl' => 3.5, '6xl' => 4.4, '7xl' => 5.25],
    ];

    public const HEADING_WEIGHT = ['500' => 'Medium', '600' => 'Semibold', '700' => 'Bold', '800' => 'Extra bold'];

    public const BODY_WEIGHT = ['400' => 'Regular', '500' => 'Medium'];

    public const LINE_HEIGHT = ['tight' => 1.45, 'normal' => 1.6, 'relaxed' => 1.75];

    public const CONTAINER = ['narrow' => '64rem', 'default' => '72rem', 'wide' => '80rem'];

    public const CONTENT = ['narrow' => '40rem', 'default' => '46rem', 'wide' => '54rem'];

    public const DENSITY = ['compact' => ['card' => '1.125rem', 'gap' => '1rem'], 'comfortable' => ['card' => '1.5rem', 'gap' => '1.5rem'], 'spacious' => ['card' => '2rem', 'gap' => '2rem']];

    public const SECTION_SPACING = ['sm' => '2.75rem', 'md' => '4rem', 'lg' => '5.5rem'];

    public const RADIUS = ['none' => '0px', 'sm' => '0.375rem', 'md' => '0.75rem', 'lg' => '1.25rem'];

    public const BORDER = ['none' => '0px', 'subtle' => '1px', 'strong' => '2px'];

    public const SHADOW = [
        'none' => 'none',
        'soft' => '0 1px 2px rgb(15 23 42 / 0.06), 0 4px 16px rgb(15 23 42 / 0.06)',
        'strong' => '0 2px 4px rgb(15 23 42 / 0.08), 0 12px 32px rgb(15 23 42 / 0.14)',
    ];

    public const BUTTON = ['rounded' => 'Rounded', 'pill' => 'Pill', 'square' => 'Square'];

    public const CARD = ['flat' => 'Flat', 'bordered' => 'Bordered', 'elevated' => 'Elevated'];

    /**
     * The first family in a font's stack, for places that take one name
     * (the admin panel). System stacks have none and return null.
     */
    public static function familyName(string $key): ?string
    {
        $stack = self::FONTS[$key]['stack'] ?? '';

        return preg_match("/^'([^']+)'/", $stack, $match) === 1 ? $match[1] : null;
    }

    /**
     * Option lists for each typography and layout setting, keyed by path.
     *
     * @return array<string, list<string>>
     */
    public static function choices(): array
    {
        return [
            'typography.heading_font' => array_keys(self::FONTS),
            'typography.body_font' => array_keys(self::FONTS),
            'typography.base_size' => array_keys(self::BASE_SIZE),
            'typography.scale' => array_keys(self::SCALE),
            'typography.heading_weight' => array_map('strval', array_keys(self::HEADING_WEIGHT)),
            'typography.body_weight' => array_map('strval', array_keys(self::BODY_WEIGHT)),
            'typography.line_height' => array_keys(self::LINE_HEIGHT),
            'layout.container' => array_keys(self::CONTAINER),
            'layout.content' => array_keys(self::CONTENT),
            'layout.density' => array_keys(self::DENSITY),
            'layout.section_spacing' => array_keys(self::SECTION_SPACING),
            'layout.radius' => array_keys(self::RADIUS),
            'layout.border' => array_keys(self::BORDER),
            'layout.shadow' => array_keys(self::SHADOW),
            'layout.button' => array_keys(self::BUTTON),
            'layout.card' => array_keys(self::CARD),
        ];
    }
}
