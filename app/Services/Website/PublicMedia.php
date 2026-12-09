<?php

namespace App\Services\Website;

use App\Enums\MediaVisibility;
use App\Models\Media;
use Illuminate\Support\Number;

/**
 * Batch-loads media for public rendering. Only public files are ever
 * returned: private files never get a URL on a public page, even when a
 * block still references one.
 */
class PublicMedia
{
    /** @var array<int, Media|null> */
    private array $loaded = [];

    /**
     * @param  iterable<int|null>  $ids
     */
    public function load(iterable $ids): void
    {
        $missing = [];

        foreach ($ids as $id) {
            if (is_int($id) && $id > 0 && ! array_key_exists($id, $this->loaded)) {
                $missing[$id] = $id;
            }
        }

        if ($missing === []) {
            return;
        }

        $found = Media::query()
            ->whereIn('id', array_values($missing))
            ->where('visibility', MediaVisibility::Public->value)
            ->get()
            ->keyBy('id');

        foreach ($missing as $id) {
            $this->loaded[$id] = $found->get($id);
        }
    }

    /**
     * Public image contract, or null when the image is missing or private.
     *
     * @return array{id: int, url: string, alt: string, width: int|null, height: int|null}|null
     */
    public function image(mixed $id, ?string $alt = null): ?array
    {
        $media = $this->find($id);

        if (! $media || ! $media->isImage()) {
            return null;
        }

        return [
            'id' => $media->id,
            'url' => $media->url(),
            'alt' => (string) ($alt ?? $media->alt_text ?? ''),
            'width' => $media->width,
            'height' => $media->height,
        ];
    }

    /**
     * Public download contract for any public file, or null when it is
     * missing or private.
     *
     * @return array{id: int, url: string, name: string, extension: string, size: string, is_image: bool}|null
     */
    public function file(mixed $id, ?string $label = null): ?array
    {
        $media = $this->find($id);

        if (! $media) {
            return null;
        }

        return [
            'id' => $media->id,
            'url' => $media->url(),
            'name' => (string) ($label ?: $media->caption ?: pathinfo($media->filename, PATHINFO_FILENAME)),
            'extension' => strtoupper($media->extension),
            'size' => Number::fileSize($media->size, maxPrecision: 1),
            'is_image' => $media->isImage(),
        ];
    }

    private function find(mixed $id): ?Media
    {
        if (! is_int($id)) {
            return null;
        }

        $this->load([$id]);

        return $this->loaded[$id] ?? null;
    }
}
