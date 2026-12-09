<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\Website\Feed;
use App\Services\Website\Sitemap;
use Illuminate\Http\Response;

/**
 * /sitemap.xml, /feed.xml and /robots.txt. They only ever contain public
 * information, so browsers and proxies may keep them for a short while.
 */
class SeoFilesController extends Controller
{
    private const MAX_AGE = 900;

    public function sitemap(Sitemap $sitemap): Response
    {
        return $this->file($sitemap->xml(), 'application/xml; charset=UTF-8');
    }

    public function feed(Feed $feed): Response
    {
        return $this->file($feed->xml(), 'application/rss+xml; charset=UTF-8');
    }

    /**
     * robots.txt asks crawlers to skip the admin and preview pages, but it is
     * no protection: those pages check permissions themselves.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /settings',
            'Disallow: /billing',
            'Disallow: /preview/',
            'Disallow: /design-preview/',
            '',
            'Sitemap: '.route('website.sitemap'),
        ];

        return $this->file(implode("\n", $lines)."\n", 'text/plain; charset=UTF-8');
    }

    private function file(string $content, string $type): Response
    {
        return response($content, 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age='.self::MAX_AGE,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
