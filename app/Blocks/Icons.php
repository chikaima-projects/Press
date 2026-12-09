<?php

namespace App\Blocks;

/**
 * Curated icon names blocks may reference. The frontend maps each name to
 * a bundled SVG component; content never stores markup or remote icons.
 */
final class Icons
{
    public const NAMES = [
        'gem', 'zap', 'shield-check', 'heart', 'star', 'rocket', 'users', 'briefcase',
        'globe', 'clock', 'check-circle', 'message-circle', 'bar-chart', 'lock', 'leaf', 'camera',
        'book-open', 'mail', 'phone', 'map-pin', 'calendar', 'gift', 'lightbulb', 'layers',
        'palette', 'code', 'truck', 'headphones', 'award', 'smile',
    ];

    /**
     * Names no longer offered, still accepted in saved content and shown
     * with their replacement (keep in step with renamedIcons in icons.ts).
     */
    public const RENAMED = [
        'sparkles' => 'gem',
    ];

    /**
     * Every name valid in stored content.
     *
     * @return list<string>
     */
    public static function accepted(): array
    {
        return [...self::NAMES, ...array_keys(self::RENAMED)];
    }
}
