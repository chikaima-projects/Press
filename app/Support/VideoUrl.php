<?php

namespace App\Support;

/**
 * Recognises YouTube and Vimeo URLs and turns them into privacy-friendly
 * embed URLs (youtube-nocookie.com, Vimeo with do-not-track). Any other URL
 * is rejected, so video blocks can never embed an arbitrary page.
 */
final class VideoUrl
{
    /**
     * @return array{provider: 'youtube'|'vimeo', id: string}|null
     */
    public static function parse(mixed $url): ?array
    {
        if (! is_string($url) || ! SafeUrl::isSafe($url, allowRelative: false) || ! str_starts_with(strtolower($url), 'https://')) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $id = match (true) {
            in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true) && $path === '/watch' => $query['v'] ?? null,
            in_array($host, ['youtube.com', 'www.youtube.com'], true) && preg_match('#^/(?:embed|shorts)/([^/]+)$#', $path, $m) === 1 => $m[1],
            $host === 'youtu.be' && preg_match('#^/([^/]+)$#', $path, $m) === 1 => $m[1],
            default => null,
        };

        if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            return ['provider' => 'youtube', 'id' => $id];
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)
            && preg_match('#^/(?:video/)?(\d{6,12})/?$#', $path, $m) === 1) {
            return ['provider' => 'vimeo', 'id' => $m[1]];
        }

        return null;
    }

    public static function embedUrl(mixed $url): ?string
    {
        $video = self::parse($url);

        return match ($video['provider'] ?? null) {
            'youtube' => "https://www.youtube-nocookie.com/embed/{$video['id']}?rel=0",
            'vimeo' => "https://player.vimeo.com/video/{$video['id']}?dnt=1",
            default => null,
        };
    }
}
