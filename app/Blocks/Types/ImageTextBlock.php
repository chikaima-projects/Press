<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\HasButtons;
use Illuminate\Validation\Rule;

class ImageTextBlock extends BlockType
{
    use HasButtons;

    public function type(): string
    {
        return 'image_text';
    }

    public function name(): string
    {
        return 'Image and text';
    }

    public function description(): string
    {
        return 'An image beside a heading, text and buttons, with the image on the left or right.';
    }

    public function icon(): string
    {
        return 'heroicon-o-photo';
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return [
            'media_id' => null,
            'alt' => null,
            'image_position' => 'left',
            'eyebrow' => null,
            'heading' => '',
            'text' => null,
            'buttons' => [],
        ];
    }

    public function rules(): array
    {
        return [
            'media_id' => ['required', 'integer', 'min:1'],
            'alt' => ['nullable', 'string', 'max:300'],
            'image_position' => ['required', Rule::in(['left', 'right'])],
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'heading' => ['required', 'string', 'max:160'],
            'text' => ['nullable', 'string', 'max:3000'],
            ...$this->buttonRules(),
        ];
    }

    public function mediaReferences(array $data): array
    {
        return is_int($data['media_id'] ?? null) ? ['media_id' => $data['media_id']] : [];
    }

    public function plainText(array $data): string
    {
        return trim(($data['heading'] ?? '').' '.($data['text'] ?? ''));
    }
}
