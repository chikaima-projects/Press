<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

class TestimonialsBlock extends BlockType
{
    public function type(): string
    {
        return 'testimonials';
    }

    public function name(): string
    {
        return 'Testimonials';
    }

    public function description(): string
    {
        return 'Quotes from customers or partners with their name, role and photo.';
    }

    public function icon(): string
    {
        return 'heroicon-o-chat-bubble-left-right';
    }

    public function variants(): array
    {
        return ['grid', 'featured'];
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['variant' => 'grid', 'heading' => null, 'items' => []];
    }

    public function rules(): array
    {
        return [
            'variant' => ['required', Rule::in($this->variants())],
            'heading' => ['nullable', 'string', 'max:160'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:12'],
            'items.*' => ['array:quote,name,position,company,media_id'],
            'items.*.quote' => ['required', 'string', 'max:1000'],
            'items.*.name' => ['required', 'string', 'max:120'],
            'items.*.position' => ['nullable', 'string', 'max:120'],
            'items.*.company' => ['nullable', 'string', 'max:120'],
            'items.*.media_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function mediaReferences(array $data): array
    {
        $references = [];

        foreach ($data['items'] ?? [] as $index => $item) {
            if (is_int($item['media_id'] ?? null)) {
                $references["items.{$index}.media_id"] = $item['media_id'];
            }
        }

        return $references;
    }

    public function plainText(array $data): string
    {
        $items = array_map(fn ($item) => ($item['quote'] ?? '').' '.($item['name'] ?? ''), $data['items'] ?? []);

        return trim(($data['heading'] ?? '').' '.implode(' ', $items));
    }
}
