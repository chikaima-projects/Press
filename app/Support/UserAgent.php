<?php

namespace App\Support;

/**
 * A short, readable name for a browser, such as "Chrome on macOS", for the
 * member's list of signed-in devices. Not meant for anything stricter.
 */
final class UserAgent
{
    /** Checked in order: Edge and Opera also say "Chrome", Chrome also says "Safari". */
    private const BROWSERS = [
        'Edg/' => 'Edge',
        'OPR/' => 'Opera',
        'Firefox/' => 'Firefox',
        'FxiOS/' => 'Firefox',
        'SamsungBrowser/' => 'Samsung Internet',
        'CriOS/' => 'Chrome',
        'Chrome/' => 'Chrome',
        'Safari/' => 'Safari',
    ];

    private const SYSTEMS = [
        'iPhone' => 'iPhone',
        'iPad' => 'iPad',
        'Android' => 'Android',
        'Windows' => 'Windows',
        'CrOS' => 'ChromeOS',
        'Mac OS X' => 'macOS',
        'Macintosh' => 'macOS',
        'Linux' => 'Linux',
    ];

    public static function describe(?string $agent): string
    {
        if ($agent === null || trim($agent) === '') {
            return 'Unknown device';
        }

        $browser = self::first(self::BROWSERS, $agent);
        $system = self::first(self::SYSTEMS, $agent);

        return match (true) {
            $browser !== null && $system !== null => "{$browser} on {$system}",
            $browser !== null => $browser,
            $system !== null => $system,
            default => 'Unknown device',
        };
    }

    public static function isMobile(?string $agent): bool
    {
        return $agent !== null && (bool) preg_match('/Mobile|iPhone|Android/i', $agent);
    }

    /**
     * @param  array<string, string>  $names
     */
    private static function first(array $names, string $agent): ?string
    {
        foreach ($names as $needle => $name) {
            if (str_contains($agent, $needle)) {
                return $name;
            }
        }

        return null;
    }
}
