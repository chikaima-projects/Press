<?php

namespace App\Support;

/**
 * The languages a website can be set to. The one list for the settings
 * page, the setup wizard, imports and the locale set on every request.
 */
final class SiteLanguages
{
    public const OPTIONS = [
        'ar' => 'Arabic',
        'de' => 'German',
        'en' => 'English',
        'es' => 'Spanish',
        'fr' => 'French',
        'ig' => 'Igbo',
        'it' => 'Italian',
        'ja' => 'Japanese',
        'nl' => 'Dutch',
        'zh' => 'Chinese (Simplified)',
    ];

    public const FALLBACK = 'en';

    public static function supports(mixed $code): bool
    {
        return is_string($code) && array_key_exists($code, self::OPTIONS);
    }

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_keys(self::OPTIONS);
    }
}
