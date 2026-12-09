<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

class GalleryBlock extends BlockType
{
    public function type(): string
    {
        return 'gallery';
    }

    public function name(): string
    {
        return 'Image gallery';
    }

    public function description(): string
    {
        return 'A responsive grid of images with an optional full-screen viewer.';
    }

    public function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'columns' => 3, 'lightbox' => true, 'images' => []];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'columns' => ['required', 'integer', Rule::in([2, 3, 4])],
            'lightbox' => ['required', 'boolean'],
            'images' => ['required', 'array', 'list', 'min:1', 'max:48'],
            'images.*' => ['array:media_id,alt,caption'],
            'images.*.media_id' => ['required', 'integer', 'min:1'],
            'images.*.alt' => ['nullable', 'string', 'max:300'],
            'images.*.caption' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function mediaReferences(array $data): array
    {
        $references = [];

        foreach ($data['images'] ?? [] as $index => $image) {
            if (is_int($image['media_id'] ?? null)) {
                $references["images.{$index}.media_id"] = $image['media_id'];
            }
        }

        return $references;
    }

    public function plainText(array $data): string
    {
        $captions = array_map(fn ($image) => (string) ($image['caption'] ?? ''), $data['images'] ?? []);

        return trim(($data['heading'] ?? '').' '.implode(' ', $captions));
    }
}
