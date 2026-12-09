<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

class ImageBlock extends BlockType
{
    public function type(): string
    {
        return 'image';
    }

    public function name(): string
    {
        return 'Image';
    }

    public function description(): string
    {
        return 'A single image from the media library with alternative text and an optional caption.';
    }

    public function icon(): string
    {
        return 'heroicon-o-photo';
    }

    public function defaults(): array
    {
        return [
            'media_id' => null,
            'alt' => null,
            'caption' => null,
            'alignment' => 'center',
        ];
    }

    public function rules(): array
    {
        return [
            'media_id' => ['required', 'integer', 'min:1'],
            'alt' => ['nullable', 'string', 'max:300'],
            'caption' => ['nullable', 'string', 'max:500'],
            'alignment' => ['required', Rule::in(['left', 'center', 'right', 'wide', 'full'])],
        ];
    }

    public function mediaReferences(array $data): array
    {
        return is_int($data['media_id'] ?? null) ? ['media_id' => $data['media_id']] : [];
    }

    public function plainText(array $data): string
    {
        return trim((string) ($data['caption'] ?? ''));
    }
}
