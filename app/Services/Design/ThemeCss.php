<?php

namespace App\Services\Design;

/**
 * Turns a validated theme into CSS custom properties for the public website.
 * Colours are checked again here and every other value comes from the fixed
 * tables in ThemeOptions, so nothing an administrator typed reaches the
 * stylesheet verbatim.
 */
final class ThemeCss
{
    /**
     * @param  array<string, mixed>  $theme
     */
    public function render(array $theme): string
    {
        $light = $this->colors($theme['colors']['light'] ?? [], 'light');
        $dark = $this->colors($theme['colors']['dark'] ?? [], 'dark');
        $typography = $theme['typography'] ?? [];
        $layout = $theme['layout'] ?? [];

        $root = [
            ...$this->palette($light, darkSurface: false),
            '--site-font-heading' => $this->pick(ThemeOptions::FONTS, $typography['heading_font'] ?? null, 'instrument_sans')['stack'],
            '--site-font-body' => $this->pick(ThemeOptions::FONTS, $typography['body_font'] ?? null, 'instrument_sans')['stack'],
            '--site-heading-weight' => (string) $this->key(ThemeOptions::HEADING_WEIGHT, $typography['heading_weight'] ?? null, '700'),
            '--site-body-weight' => (string) $this->key(ThemeOptions::BODY_WEIGHT, $typography['body_weight'] ?? null, '400'),
            '--site-leading' => (string) $this->pick(ThemeOptions::LINE_HEIGHT, $typography['line_height'] ?? null, 'normal'),
            '--site-container' => $this->pick(ThemeOptions::CONTAINER, $layout['container'] ?? null, 'default'),
            '--site-content' => $this->pick(ThemeOptions::CONTENT, $layout['content'] ?? null, 'default'),
            '--site-section' => $this->pick(ThemeOptions::SECTION_SPACING, $layout['section_spacing'] ?? null, 'md'),
            '--site-card-padding' => $this->pick(ThemeOptions::DENSITY, $layout['density'] ?? null, 'comfortable')['card'],
            '--site-gap' => $this->pick(ThemeOptions::DENSITY, $layout['density'] ?? null, 'comfortable')['gap'],
            '--site-radius' => $radius = $this->pick(ThemeOptions::RADIUS, $layout['radius'] ?? null, 'md'),
            '--site-button-radius' => match ($this->key(ThemeOptions::BUTTON, $layout['button'] ?? null, 'rounded')) {
                'pill' => '9999px',
                'square' => '0px',
                default => $radius,
            },
            '--site-border-width' => $this->pick(ThemeOptions::BORDER, $layout['border'] ?? null, 'subtle'),
            '--site-shadow' => $this->pick(ThemeOptions::SHADOW, $layout['shadow'] ?? null, 'soft'),
            ...$this->card($this->key(ThemeOptions::CARD, $layout['card'] ?? null, 'bordered')),
        ];

        $scale = $this->pick(ThemeOptions::SCALE, $typography['scale'] ?? null, 'default');
        $site = [];

        foreach ($scale as $size => $rem) {
            $site["--text-{$size}"] = $rem.'rem';
        }

        $css = ':root{'.$this->declarations($root).'}'
            .'.dark{'.$this->declarations($this->palette($dark, darkSurface: true)).'}'
            .'html:has(.site-root){font-size:'.$this->pick(ThemeOptions::BASE_SIZE, $typography['base_size'] ?? null, 'md').'}'
            .'.site-root{'.$this->declarations($site).'}';

        // Defence in depth: the output is printed inside a <style> element.
        return str_replace(['<', '>'], '', $css);
    }

    /**
     * @param  array<string, string>  $c
     * @return array<string, string>
     */
    private function palette(array $c, bool $darkSurface): array
    {
        return [
            '--site-background' => $c['background'],
            '--site-surface' => $c['surface'],
            '--site-muted' => "color-mix(in srgb, {$c['text']} 6%, {$c['background']})",
            '--site-text' => $c['text'],
            '--site-text-muted' => $c['text_muted'],
            '--site-border' => $c['border'],
            '--site-primary' => $c['primary'],
            '--site-primary-contrast' => Contrast::onColor($c['primary']),
            '--site-secondary' => $c['secondary'],
            '--site-secondary-contrast' => Contrast::onColor($c['secondary']),
            '--site-accent' => $c['accent'],
            '--site-accent-contrast' => Contrast::onColor($c['accent']),
            '--site-success' => $c['success'],
            '--site-warning' => $c['warning'],
            '--site-error' => $c['error'],
            '--site-dark' => $darkSurface ? "color-mix(in srgb, {$c['background']} 55%, #000000)" : (Contrast::onColor($c['text']) === '#ffffff' ? $c['text'] : '#0f172a'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function card(string $style): array
    {
        return match ($style) {
            'flat' => ['--site-card-background' => 'var(--site-surface)', '--site-card-border' => '0px', '--site-card-shadow' => 'none'],
            'elevated' => ['--site-card-background' => 'var(--site-background)', '--site-card-border' => '0px', '--site-card-shadow' => 'var(--site-shadow)'],
            default => ['--site-card-background' => 'var(--site-background)', '--site-card-border' => 'max(var(--site-border-width), 1px)', '--site-card-shadow' => 'none'],
        };
    }

    /**
     * @param  array<array-key, mixed>  $colors
     * @return array<string, string>
     */
    private function colors(array $colors, string $mode): array
    {
        $fallback = ThemePresets::get(ThemePresets::DEFAULT)['colors'][$mode];
        $result = [];

        foreach (array_keys(ThemeOptions::COLORS) as $key) {
            $result[$key] = Contrast::isHex($colors[$key] ?? null) ? strtolower($colors[$key]) : $fallback[$key];
        }

        return $result;
    }

    /**
     * @template T
     *
     * @param  array<array-key, T>  $options
     * @return T
     */
    private function pick(array $options, mixed $key, string $default): mixed
    {
        return $options[$this->key($options, $key, $default)];
    }

    /**
     * @param  array<array-key, mixed>  $options
     */
    private function key(array $options, mixed $key, string $default): string
    {
        return is_scalar($key) && array_key_exists((string) $key, $options) ? (string) $key : $default;
    }

    /**
     * @param  array<string, string|float>  $values
     */
    private function declarations(array $values): string
    {
        $out = '';

        foreach ($values as $name => $value) {
            $out .= "{$name}:{$value};";
        }

        return $out;
    }
}
