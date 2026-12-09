<?php

namespace App\Services\Website;

use App\Blocks\BlockRegistry;
use App\Blocks\RichText\RichTextRenderer;
use App\Support\VideoUrl;

/**
 * Turns stored blocks into the public data contract the React renderer
 * receives. Every block type has an explicit shape here: media IDs become
 * public image objects, rich text becomes escaped HTML, and blocks hidden
 * through their visibility setting are removed before they leave the
 * server.
 *
 * Keep the shapes in sync with resources/js/types/blocks.ts.
 */
class BlockPresenter
{
    private RichTextRenderer $richText;

    /** @var list<array{id: string, text: string, level: int}> */
    private array $headings = [];

    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly PublicMedia $media,
    ) {
        $this->richText = new RichTextRenderer($media);
    }

    /**
     * @param  array<string, mixed>  $context  Added to log entries for invalid blocks.
     * @return list<array<string, mixed>>
     */
    public function present(mixed $blocks, array $context = []): array
    {
        $this->headings = [];
        $this->richText->resetHeadingIds();

        $prepared = $this->registry->prepareForRender(
            is_array($blocks) ? $this->registry->upgrade($blocks) : [],
            $context,
        );

        $this->media->load(array_values($this->registry->mediaReferences($prepared)));

        return $this->list($prepared);
    }

    /**
     * Headings found in rich text blocks by the last present() call, for a
     * table of contents.
     *
     * @return list<array{id: string, text: string, level: int}>
     */
    public function headings(): array
    {
        return $this->headings;
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return list<array<string, mixed>>
     */
    private function list(array $blocks): array
    {
        $presented = [];

        foreach ($blocks as $block) {
            $settings = is_array($block['settings'] ?? null) ? $block['settings'] : [];

            if (($settings['visibility'] ?? null) === 'hidden') {
                continue;
            }

            $data = $this->data((string) $block['type'], is_array($block['data'] ?? null) ? $block['data'] : []);

            if ($data === null) {
                continue;
            }

            $presented[] = [
                'id' => (string) $block['id'],
                'type' => (string) $block['type'],
                'data' => $data,
                'settings' => array_filter($settings, fn ($value) => $value !== null),
            ];
        }

        return $presented;
    }

    /**
     * Public data for one block, or null when the block has nothing to show
     * (for example an image block whose image was removed).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function data(string $type, array $data): ?array
    {
        return match ($type) {
            'hero' => [
                'variant' => $data['variant'],
                'heading' => $data['heading'],
                'subheading' => $data['subheading'],
                'image' => $this->media->image($data['image_id']),
                'buttons' => $this->buttons($data['buttons']),
            ],
            'rich_text' => $this->richText($data),
            'image' => ($image = $this->media->image($data['media_id'], $data['alt'])) ? [
                'image' => $image,
                'caption' => $data['caption'],
                'alignment' => $data['alignment'],
            ] : null,
            'section' => [
                'variant' => $data['variant'],
                'columns' => array_map(
                    fn (array $column) => ['blocks' => $this->list($column['blocks'] ?? [])],
                    $data['columns'],
                ),
            ],
            'gallery' => $this->gallery($data),
            'image_text' => [
                'image' => $this->media->image($data['media_id'], $data['alt']),
                'image_position' => $data['image_position'],
                'eyebrow' => $data['eyebrow'],
                'heading' => $data['heading'],
                'text' => $data['text'],
                'buttons' => $this->buttons($data['buttons']),
            ],
            'feature_grid' => [
                'heading' => $data['heading'],
                'intro' => $data['intro'],
                'columns' => $data['columns'],
                'items' => array_map(fn (array $item) => [
                    'icon' => $item['icon'] ?? null,
                    'title' => $item['title'],
                    'description' => $item['description'] ?? null,
                    'link' => filled($item['link_url'] ?? null)
                        ? ['label' => $item['link_label'] ?? '', 'url' => $item['link_url']]
                        : null,
                ], $data['items']),
            ],
            'call_to_action' => [
                'variant' => $data['variant'],
                'heading' => $data['heading'],
                'text' => $data['text'],
                'buttons' => $this->buttons($data['buttons']),
            ],
            'faq' => [
                'heading' => $data['heading'],
                'items' => array_map(fn (array $item) => [
                    'question' => $item['question'],
                    'answer' => $item['answer'],
                ], $data['items']),
            ],
            'testimonials' => [
                'variant' => $data['variant'],
                'heading' => $data['heading'],
                'items' => array_map(fn (array $item) => [
                    'quote' => $item['quote'],
                    'name' => $item['name'],
                    'position' => $item['position'] ?? null,
                    'company' => $item['company'] ?? null,
                    'image' => $this->media->image($item['media_id'] ?? null, $item['name']),
                ], $data['items']),
            ],
            'video' => $this->video($data),
            'spacer' => ['size' => $data['size'], 'divider' => $data['divider']],
            'files' => $this->files($data),
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function richText(array $data): array
    {
        $rendered = $this->richText->render($data['content']);
        array_push($this->headings, ...$rendered['headings']);

        return ['html' => $rendered['html']];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function gallery(array $data): ?array
    {
        $images = [];

        foreach ($data['images'] as $item) {
            if ($image = $this->media->image($item['media_id'], $item['alt'] ?? null)) {
                $images[] = ['image' => $image, 'caption' => $item['caption'] ?? null];
            }
        }

        return $images === [] ? null : [
            'heading' => $data['heading'],
            'columns' => $data['columns'],
            'lightbox' => $data['lightbox'],
            'images' => $images,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function files(array $data): ?array
    {
        $files = [];

        foreach ($data['files'] as $item) {
            if ($file = $this->media->file($item['media_id'], $item['label'] ?? null)) {
                $files[] = $file + ['description' => $item['description'] ?? null];
            }
        }

        return $files === [] ? null : ['heading' => $data['heading'], 'files' => $files];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function video(array $data): ?array
    {
        $video = VideoUrl::parse($data['url']);

        return $video ? [
            'provider' => $video['provider'],
            'embed_url' => VideoUrl::embedUrl($data['url']),
            'watch_url' => $data['url'],
            'title' => $data['title'],
            'caption' => $data['caption'],
            'aspect_ratio' => $data['aspect_ratio'],
        ] : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $buttons
     * @return list<array{label: string, url: string, style: string}>
     */
    private function buttons(array $buttons): array
    {
        return array_values(array_map(fn (array $button) => [
            'label' => $button['label'],
            'url' => $button['url'],
            'style' => $button['style'],
        ], $buttons));
    }
}
