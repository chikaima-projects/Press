<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;

class FaqBlock extends BlockType
{
    public function type(): string
    {
        return 'faq';
    }

    public function name(): string
    {
        return 'FAQ';
    }

    public function description(): string
    {
        return 'Questions and answers shown as an accessible accordion.';
    }

    public function icon(): string
    {
        return 'heroicon-o-question-mark-circle';
    }

    public function defaults(): array
    {
        return ['heading' => null, 'items' => []];
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'padding', 'width', 'visibility'];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:40'],
            'items.*' => ['array:question,answer'],
            'items.*.question' => ['required', 'string', 'max:300'],
            'items.*.answer' => ['required', 'string', 'max:3000'],
        ];
    }

    public function plainText(array $data): string
    {
        $items = array_map(fn ($item) => ($item['question'] ?? '').' '.($item['answer'] ?? ''), $data['items'] ?? []);

        return trim(($data['heading'] ?? '').' '.implode(' ', $items));
    }
}
