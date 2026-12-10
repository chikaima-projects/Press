<?php

namespace App\Services\Website;

use Illuminate\Support\Str;

/**
 * Builds the metadata printed into the initial HTML of public pages:
 * title, description, canonical URL, robots, Open Graph, Twitter/X card
 * and JSON-LD structured data. Rendered by resources/views/partials/seo.blade.php,
 * so crawlers get it whether or not server-side rendering is running.
 */
class Seo
{
    /** @var array<string, mixed> */
    private array $meta = [];

    /** @var list<array<string, mixed>> */
    private array $graph = [];

    public function __construct(private readonly SiteInfo $site) {}

    /**
     * @param  array<string, mixed>  $options  title, description, canonical, noindex,
     *                                         image, type (website|article), document_title
     */
    public function page(array $options): self
    {
        $siteName = $this->site->name();
        $title = trim((string) ($options['title'] ?? ''));
        $description = $this->clean($options['description'] ?? null) ?: $this->clean($this->site->description());
        $canonical = $options['canonical'] ?? url()->current();
        // Social previews need a full address; pictures on this server are stored as /storage/...
        $image = filled($options['image'] ?? null) ? url((string) $options['image']) : null;

        $this->meta = [
            'title' => $options['document_title'] ?? ($title === '' || $title === $siteName ? $siteName : "{$title} – {$siteName}"),
            'description' => $description,
            'canonical' => $canonical,
            'robots' => ($options['noindex'] ?? false) ? 'noindex, nofollow' : 'index, follow, max-image-preview:large',
            'og' => array_filter([
                'type' => $options['type'] ?? 'website',
                'site_name' => $siteName,
                'title' => $options['og_title'] ?? ($title ?: $siteName),
                'description' => $options['og_description'] ?? $description,
                'url' => $canonical,
                'image' => $image,
            ]),
            'twitter' => array_filter([
                'card' => $image ? 'summary_large_image' : 'summary',
                'title' => $options['og_title'] ?? ($title ?: $siteName),
                'description' => $options['og_description'] ?? $description,
                'image' => $image,
            ]),
            'article' => $options['article'] ?? [],
        ];

        $this->graph = ($options['noindex'] ?? false) ? [] : [$this->organization(), $this->website()];

        return $this;
    }

    /**
     * Metadata for pages that must reveal nothing about what they protect.
     */
    public function restricted(string $title): self
    {
        $this->meta = [
            'title' => $title.' – '.$this->site->name(),
            'description' => null,
            'canonical' => null,
            'robots' => 'noindex, nofollow',
            'og' => [],
            'twitter' => [],
            'article' => [],
        ];
        $this->graph = [];

        return $this;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    public function addSchema(array $node): self
    {
        if ($this->meta['robots'] !== 'noindex, nofollow') {
            $this->graph[] = $node;
        }

        return $this;
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     */
    public function breadcrumbs(array $items): self
    {
        return $this->addSchema([
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ], $items, array_keys($items)),
        ]);
    }

    public function title(): string
    {
        return (string) ($this->meta['title'] ?? $this->site->name());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->meta + [
            'json_ld' => $this->graph === [] ? null : ['@context' => 'https://schema.org', '@graph' => $this->graph],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function organization(): array
    {
        return [
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => $this->site->name(),
            'url' => url('/'),
            'logo' => $this->site->logoUrl(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function website(): array
    {
        return array_filter([
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'name' => $this->site->name(),
            'url' => url('/'),
            'description' => $this->clean($this->site->description()),
            'publisher' => ['@id' => url('/').'#organization'],
        ]);
    }

    private function clean(mixed $text): ?string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)) ?? '');

        return $text === '' ? null : Str::limit($text, 300);
    }
}
