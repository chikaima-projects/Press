<?php

namespace App\Services\Design;

/**
 * Checks custom CSS from the Design page before it is stored. The CSS is
 * printed inside a <style> element, so nothing may close that element or
 * pull in outside code; everything else is plain CSS and allowed.
 */
final class CustomCss
{
    public const MAX_LENGTH = 50000;

    /**
     * Rejected anywhere in the CSS, with the reason shown to the editor.
     */
    private const FORBIDDEN = [
        '<' => 'The "<" character is not allowed; CSS never needs it.',
        '@import' => '@import is not allowed. Paste the CSS itself instead.',
        'javascript:' => 'javascript: addresses are not allowed.',
        'vbscript:' => 'vbscript: addresses are not allowed.',
        'expression(' => 'CSS expressions are not allowed.',
        'behavior:' => 'The behavior property is not allowed.',
        '-moz-binding' => '-moz-binding is not allowed.',
    ];

    /**
     * Why the CSS cannot be saved, or null when it can.
     */
    public static function error(?string $css): ?string
    {
        if ($css === null || $css === '') {
            return null;
        }

        if (mb_strlen($css) > self::MAX_LENGTH) {
            return 'Keep custom CSS under '.number_format(self::MAX_LENGTH).' characters.';
        }

        // Comments and escapes could hide a word ("java\73 cript:"), so check a decoded copy too.
        $decoded = strtolower((string) preg_replace_callback(
            '/\\\\([0-9a-fA-F]{1,6})\s?/',
            fn (array $m) => mb_chr((int) hexdec($m[1])) ?: '',
            (string) preg_replace('#/\*.*?\*/#s', '', $css),
        ));
        $decoded = (string) preg_replace('/\\\\(.)/', '$1', $decoded);

        foreach (self::FORBIDDEN as $needle => $reason) {
            if (str_contains(strtolower($css), $needle) || str_contains($decoded, $needle) || str_contains(preg_replace('/\s+/', '', $decoded) ?? '', $needle)) {
                return $reason;
            }
        }

        return null;
    }
}
