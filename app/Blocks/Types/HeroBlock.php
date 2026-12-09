<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\HasButtons;
use Illuminate\Validation\Rule;

class HeroBlock extends BlockType
{
    use HasButtons;

    public function type(): string
    {
        return 'hero';
    }

    public function name(): string
    {
        return 'Hero';
    }

    public function description(): string
    {
        return 'Large introductory section with a heading, supporting text, an optional image and up to two buttons.';
    }

    public function icon(): string
    {
        return 'heroicon-o-sparkles';
    }

    public function variants(): array
    {
        return ['centered', 'split', 'background_image'];
    }

    public function controls(): array
    {
        return ['anchor', 'alignment', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return [
            'variant' => 'centered',
            'heading' => '',
            'subheading' => null,
            'image_id' => null,
            'buttons' => [],
        ];
    }

    public function rules(): array
    {
        return [
            'variant' => ['required', Rule::in($this->variants())],
            'heading' => ['required', 'string', 'max:160'],
            'subheading' => ['nullable', 'string', 'max:400'],
            'image_id' => ['nullable', 'integer', 'min:1', 'required_if:variant,background_image'],
            ...$this->buttonRules(),
        ];
    }

    public function mediaReferences(array $data): array
    {
        return is_int($data['image_id'] ?? null) ? ['image_id' => $data['image_id']] : [];
    }

    public function plainText(array $data): string
    {
        return trim(($data['heading'] ?? '').' '.($data['subheading'] ?? ''));
    }
}
