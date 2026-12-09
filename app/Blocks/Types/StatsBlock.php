<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\ListsMedia;

class StatsBlock extends BlockType
{
    use ListsMedia;

    public function type(): string
    {
        return 'stats';
    }

    public function name(): string
    {
        return 'Statistics';
    }

    public function description(): string
    {
        return 'Key numbers with a label, optionally counting up when they come into view.';
    }

    public function icon(): string
    {
        return 'heroicon-o-chart-bar';
    }

    public function controls(): array
    {
        return ['anchor', 'alignment', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'intro' => null, 'animate' => true, 'items' => []];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:500'],
            'animate' => ['boolean'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:8'],
            'items.*' => ['array:value,prefix,suffix,label,description'],
            'items.*.value' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999'],
            'items.*.prefix' => ['nullable', 'string', 'max:8'],
            'items.*.suffix' => ['nullable', 'string', 'max:12'],
            'items.*.label' => ['required', 'string', 'max:80'],
            'items.*.description' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function plainText(array $data): string
    {
        return $this->listText($data, 'items', ['label', 'description']);
    }
}
