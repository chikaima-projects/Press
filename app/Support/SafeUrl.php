<?php

namespace App\Support;

/**
 * Validates URLs that end up in links and buttons on the public website.
 *
 * Allowed: http(s) URLs with a host, mailto: and tel: links, site-relative
 * paths ("/about") and in-page anchors ("#contact"). Everything else
 * (javascript:, data:, vbscript:, protocol-relative "//host", backslashes,
 * control characters) is rejected.
 */
final class SafeUrl
{
    public const MAX_LENGTH = 2048;

    public static function isSafe(mixed $url, bool $allowRelative = true): bool
    {
        if (! is_string($url) || $url === '' || strlen($url) > self::MAX_LENGTH) {
            return false;
        }

        // Whitespace and control characters can be used to smuggle schemes
        // past naive parsers (e.g. "java\tscript:").
        if (preg_match('/[\x00-\x20\x7F\\\\]/', $url)) {
            return false;
        }

        if (str_starts_with($url, '#')) {
            return $allowRelative && (bool) preg_match('/^#[A-Za-z][A-Za-z0-9_-]*$/', $url);
        }

        if (str_starts_with($url, '/')) {
            return $allowRelative && ! str_starts_with($url, '//');
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return match ($scheme) {
            'http', 'https' => filter_var($url, FILTER_VALIDATE_URL) !== false
                && filled(parse_url($url, PHP_URL_HOST)),
            'mailto' => filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL) !== false,
            'tel' => (bool) preg_match('/^tel:\+?[0-9().-]{3,32}$/', $url),
            default => false,
        };
    }
}
