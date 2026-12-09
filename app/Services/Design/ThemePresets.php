<?php

namespace App\Services\Design;

/**
 * The built-in themes. Each one passes the WCAG AA contrast checks in
 * Contrast::warnings() in light and dark mode.
 */
final class ThemePresets
{
    public const DEFAULT = 'clean';

    /**
     * @return array<string, string>
     */
    public static function names(): array
    {
        return ['clean' => 'Clean', 'editorial' => 'Editorial', 'bold' => 'Bold', 'minimal' => 'Minimal'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function get(string $key): array
    {
        $presets = self::all();

        return $presets[$key] ?? $presets[self::DEFAULT];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        $status = ['success' => '#15803d', 'warning' => '#b45309', 'error' => '#b91c1c'];
        $darkStatus = ['success' => '#4ade80', 'warning' => '#fbbf24', 'error' => '#f87171'];

        return [
            'clean' => [
                'colors' => [
                    'light' => ['primary' => '#7c3aed', 'secondary' => '#0f172a', 'accent' => '#60a5fa', 'background' => '#ffffff', 'surface' => '#f8fafc', 'text' => '#0f172a', 'text_muted' => '#475569', 'border' => '#e2e8f0', ...$status],
                    'dark' => ['primary' => '#a78bfa', 'secondary' => '#e2e8f0', 'accent' => '#60a5fa', 'background' => '#020617', 'surface' => '#0f172a', 'text' => '#f8fafc', 'text_muted' => '#94a3b8', 'border' => '#1e293b', ...$darkStatus],
                ],
                'typography' => ['heading_font' => 'instrument_sans', 'body_font' => 'instrument_sans', 'base_size' => 'md', 'scale' => 'default', 'heading_weight' => '700', 'body_weight' => '400', 'line_height' => 'normal'],
                'layout' => ['container' => 'default', 'content' => 'default', 'density' => 'comfortable', 'section_spacing' => 'md', 'radius' => 'md', 'border' => 'subtle', 'shadow' => 'soft', 'button' => 'rounded', 'card' => 'bordered'],
            ],
            'editorial' => [
                'colors' => [
                    'light' => ['primary' => '#9f1239', 'secondary' => '#1c1917', 'accent' => '#d6b98c', 'background' => '#fffdf8', 'surface' => '#f6f1e7', 'text' => '#1c1917', 'text_muted' => '#57534e', 'border' => '#e7e0d2', ...$status],
                    'dark' => ['primary' => '#fda4af', 'secondary' => '#f5f5f4', 'accent' => '#d6b98c', 'background' => '#141210', 'surface' => '#1f1c19', 'text' => '#f5f5f4', 'text_muted' => '#a8a29e', 'border' => '#2f2a25', ...$darkStatus],
                ],
                'typography' => ['heading_font' => 'fraunces', 'body_font' => 'source_serif', 'base_size' => 'lg', 'scale' => 'dramatic', 'heading_weight' => '600', 'body_weight' => '400', 'line_height' => 'relaxed'],
                'layout' => ['container' => 'default', 'content' => 'narrow', 'density' => 'comfortable', 'section_spacing' => 'lg', 'radius' => 'sm', 'border' => 'subtle', 'shadow' => 'none', 'button' => 'square', 'card' => 'flat'],
            ],
            'bold' => [
                'colors' => [
                    'light' => ['primary' => '#e11d48', 'secondary' => '#111827', 'accent' => '#facc15', 'background' => '#ffffff', 'surface' => '#fff1f2', 'text' => '#111827', 'text_muted' => '#4b5563', 'border' => '#fecdd3', ...$status],
                    'dark' => ['primary' => '#fb7185', 'secondary' => '#f9fafb', 'accent' => '#facc15', 'background' => '#0b0b12', 'surface' => '#18181f', 'text' => '#f9fafb', 'text_muted' => '#a1a1aa', 'border' => '#27272a', ...$darkStatus],
                ],
                'typography' => ['heading_font' => 'space_grotesk', 'body_font' => 'inter', 'base_size' => 'md', 'scale' => 'dramatic', 'heading_weight' => '800', 'body_weight' => '400', 'line_height' => 'normal'],
                'layout' => ['container' => 'wide', 'content' => 'default', 'density' => 'spacious', 'section_spacing' => 'lg', 'radius' => 'lg', 'border' => 'none', 'shadow' => 'strong', 'button' => 'pill', 'card' => 'elevated'],
            ],
            'minimal' => [
                'colors' => [
                    'light' => ['primary' => '#171717', 'secondary' => '#404040', 'accent' => '#a3a3a3', 'background' => '#ffffff', 'surface' => '#fafafa', 'text' => '#171717', 'text_muted' => '#525252', 'border' => '#e5e5e5', ...$status],
                    'dark' => ['primary' => '#fafafa', 'secondary' => '#d4d4d4', 'accent' => '#737373', 'background' => '#0a0a0a', 'surface' => '#141414', 'text' => '#fafafa', 'text_muted' => '#a3a3a3', 'border' => '#262626', ...$darkStatus],
                ],
                'typography' => ['heading_font' => 'inter', 'body_font' => 'inter', 'base_size' => 'md', 'scale' => 'compact', 'heading_weight' => '600', 'body_weight' => '400', 'line_height' => 'normal'],
                'layout' => ['container' => 'narrow', 'content' => 'default', 'density' => 'compact', 'section_spacing' => 'md', 'radius' => 'none', 'border' => 'subtle', 'shadow' => 'none', 'button' => 'square', 'card' => 'bordered'],
            ],
        ];
    }
}
