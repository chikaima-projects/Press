<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\HasButtons;
use App\Blocks\Concerns\ListsMedia;
use App\Blocks\Icons;
use Illuminate\Validation\Rule;

class ServicesBlock extends BlockType
{
    use HasButtons, ListsMedia;

    public function type(): string
    {
        return 'services';
    }

    public function name(): string
    {
        return 'Services';
    }

    public function description(): string
    {
        return 'What you offer, each with an icon, a short description, an optional price and a link.';
    }

    public function icon(): string
    {
        return 'heroicon-o-briefcase';
    }

    public function controls(): array
    {
        return ['anchor', 'alignment', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'intro' => null, 'columns' => 3, 'items' => []];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:500'],
            'columns' => ['required', 'integer', Rule::in([2, 3, 4])],
            'items' => ['required', 'array', 'list', 'min:1', 'max:12'],
            'items.*' => ['array:icon,title,description,price,link_label,link_url'],
            'items.*.icon' => ['nullable', Rule::in(Icons::accepted())],
            'items.*.title' => ['required', 'string', 'max:120'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
            'items.*.price' => ['nullable', 'string', 'max:60'],
            'items.*.link_label' => ['nullable', 'string', 'max:60', 'required_with:items.*.link_url'],
            'items.*.link_url' => ['nullable', 'string', self::safeUrlRule()],
        ];
    }

    public function plainText(array $data): string
    {
        return $this->listText($data, 'items', ['title', 'description', 'price']);
    }
}
