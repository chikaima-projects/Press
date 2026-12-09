<?php

namespace App\Services\Website;

use App\Models\Post;
use XMLWriter;

/**
 * /feed.xml: an RSS 2.0 feed of the newest live, public posts. Restricted
 * (unlisted, private, password, members-only or plan-locked) and
 * unpublished posts never appear.
 */
class Feed
{
    public const LIMIT = 20;

    public function __construct(
        private readonly ContentPresenter $presenter,
        private readonly SiteInfo $site,
        private readonly PublicCache $cache,
    ) {}

    public function xml(): string
    {
        return $this->cache->remember('feed', function (): string {
            $posts = Post::query()
                ->listed()
                ->whereNotNull('published_slug')
                ->with(['publishedVersion', 'author', 'categories'])
                ->orderByDesc('first_published_at')
                ->orderByDesc('id')
                ->limit(self::LIMIT)
                ->get();

            $xml = new XMLWriter;
            $xml->openMemory();
            $xml->startDocument('1.0', 'UTF-8');
            $xml->startElement('rss');
            $xml->writeAttribute('version', '2.0');
            $xml->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');
            $xml->writeAttribute('xmlns:dc', 'http://purl.org/dc/elements/1.1/');

            $xml->startElement('channel');
            $xml->writeElement('title', $this->site->name());
            $xml->writeElement('link', route('blog.index'));
            $xml->writeElement('description', $this->site->description() ?: $this->site->name());
            $xml->writeElement('language', str_replace('_', '-', app()->getLocale()));
            $xml->startElement('atom:link');
            $xml->writeAttribute('href', route('website.feed'));
            $xml->writeAttribute('rel', 'self');
            $xml->writeAttribute('type', 'application/rss+xml');
            $xml->endElement();

            $latest = $posts->max(fn (Post $post) => $post->published_at);

            if ($latest !== null) {
                $xml->writeElement('lastBuildDate', $latest->toRssString());
            }

            foreach ($this->presenter->postSummaries($posts) as $summary) {
                $xml->startElement('item');
                $xml->writeElement('title', $summary['title']);
                $xml->writeElement('link', $summary['url']);
                $xml->startElement('guid');
                $xml->writeAttribute('isPermaLink', 'true');
                $xml->text($summary['url']);
                $xml->endElement();

                if ($summary['published_at'] !== null) {
                    $xml->writeElement('pubDate', now()->parse($summary['published_at'])->toRssString());
                }

                if (filled($summary['excerpt'])) {
                    $xml->writeElement('description', (string) $summary['excerpt']);
                }

                if ($summary['author'] !== null) {
                    $xml->writeElement('dc:creator', $summary['author']['name']);
                }

                foreach ($summary['categories'] as $category) {
                    $xml->writeElement('category', $category['name']);
                }

                $xml->endElement();
            }

            $xml->endElement();
            $xml->endElement();
            $xml->endDocument();

            return $xml->outputMemory();
        });
    }
}
