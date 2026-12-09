<?php

namespace App\Services\Design;

/**
 * A Filament colour palette (50 … 950) built around one theme colour, which
 * becomes shade 600 exactly, the shade Filament uses for buttons and links.
 * Filament's own Color::hex() spreads the colour across the scale and comes
 * out noticeably duller, so the admin would not match the website.
 */
final class AdminPalette
{
    /** Share of the original chroma kept at each shade. */
    private const CHROMA = [50 => 0.12, 100 => 0.22, 200 => 0.38, 300 => 0.6, 400 => 0.82, 500 => 0.95, 600 => 1.0, 700 => 0.92, 800 => 0.78, 900 => 0.62, 950 => 0.45];

    /** Target lightness for the lightest and darkest shades. */
    private const LIGHTNESS = [50 => 0.975, 100 => 0.945, 200 => 0.895, 300 => 0.82, 400 => 0.73];

    private const DARK = [700 => 0.86, 800 => 0.72, 900 => 0.6, 950 => 0.42];

    /**
     * @return array<int, string>
     */
    public static function from(string $hex): array
    {
        [$l, $c, $h] = self::oklch($hex);
        $palette = [];

        foreach (self::CHROMA as $shade => $chroma) {
            $lightness = match (true) {
                $shade < 500 => self::LIGHTNESS[$shade],
                $shade === 500 => max($l, ($l + 0.66) / 2),
                $shade === 600 => $l,
                default => $l * self::DARK[$shade],
            };

            $palette[$shade] = sprintf('oklch(%.4f %.4f %.3f)', max(0.0, min(1.0, max($lightness, $shade < 600 ? $l : 0.0))), $c * $chroma, $h);
        }

        return $palette;
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    public static function oklch(string $hex): array
    {
        [$r, $g, $b] = array_map(function (string $pair): float {
            $v = hexdec($pair) / 255;

            return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        $lms = [
            0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b,
            0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b,
            0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b,
        ];
        [$l_, $m_, $s_] = array_map(fn (float $v) => $v <= 0 ? 0.0 : $v ** (1 / 3), $lms);

        $L = 0.2104542553 * $l_ + 0.7936177850 * $m_ - 0.0040720468 * $s_;
        $A = 1.9779984951 * $l_ - 2.4285922050 * $m_ + 0.4505937099 * $s_;
        $B = 0.0259040371 * $l_ + 0.7827717662 * $m_ - 0.8086757660 * $s_;

        $hue = rad2deg(atan2($B, $A));

        return [$L, sqrt($A ** 2 + $B ** 2), $hue < 0 ? $hue + 360 : $hue];
    }
}
