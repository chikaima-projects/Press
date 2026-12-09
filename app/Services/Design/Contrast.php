<?php

namespace App\Services\Design;

/**
 * WCAG 2.x contrast checks for the colour pairs the public website uses.
 * Passing these checks does not make a site accessible on its own.
 */
final class Contrast
{
    public const AA_TEXT = 4.5;

    public static function ratio(string $foreground, string $background): float
    {
        $a = self::luminance($foreground);
        $b = self::luminance($background);

        return round((max($a, $b) + 0.05) / (min($a, $b) + 0.05), 2);
    }

    /**
     * The more readable of white and near-black text on a colour.
     */
    public static function onColor(string $background): string
    {
        return self::ratio('#ffffff', $background) >= self::ratio('#0f172a', $background) ? '#ffffff' : '#0f172a';
    }

    /**
     * Human-readable warnings for a theme's colours, in both modes.
     *
     * @param  array<string, mixed>  $colors  ['light' => [...], 'dark' => [...]]
     * @return list<string>
     */
    public static function warnings(array $colors): array
    {
        $warnings = [];

        foreach (['light' => 'Light mode', 'dark' => 'Dark mode'] as $mode => $label) {
            $c = $colors[$mode] ?? [];

            if (! self::complete($c)) {
                continue;
            }

            $checks = [
                ['text', 'background', 'Text on the background'],
                ['text', 'surface', 'Text on surfaces'],
                ['text_muted', 'background', 'Muted text on the background'],
                ['text_muted', 'surface', 'Muted text on surfaces'],
                ['primary', 'background', 'Links (primary colour) on the background'],
                ['error', 'background', 'Error messages on the background'],
            ];

            foreach ($checks as [$fg, $bg, $what]) {
                $ratio = self::ratio($c[$fg], $c[$bg]);

                if ($ratio < self::AA_TEXT) {
                    $warnings[] = sprintf('%s: %s has a contrast of %.2f:1 (needs 4.5:1).', $label, $what, $ratio);
                }
            }

            foreach (['primary' => 'Primary', 'secondary' => 'Secondary', 'accent' => 'Accent'] as $key => $name) {
                $ratio = self::ratio(self::onColor($c[$key]), $c[$key]);

                if ($ratio < self::AA_TEXT) {
                    $warnings[] = sprintf('%s: text on %s backgrounds has a contrast of %.2f:1 (needs 4.5:1).', $label, strtolower($name), $ratio);
                }
            }
        }

        return array_values(array_unique($warnings));
    }

    /**
     * @param  array<string, mixed>  $colors
     */
    private static function complete(array $colors): bool
    {
        foreach (array_keys(ThemeOptions::COLORS) as $key) {
            if (! is_string($colors[$key] ?? null) || ! self::isHex($colors[$key])) {
                return false;
            }
        }

        return true;
    }

    public static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
    }

    private static function luminance(string $hex): float
    {
        $channels = array_map(fn (string $pair) => hexdec($pair) / 255, str_split(substr($hex, 1), 2));
        [$r, $g, $b] = array_map(fn (float $v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $channels);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
