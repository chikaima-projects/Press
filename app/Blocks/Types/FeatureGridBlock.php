<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\HasButtons;
use App\Blocks\Icons;
use Illuminate\Validation\Rule;

class FeatureGridBlock extends BlockType
{
    use HasButtons;

    public function type(): string
    {
        return 'feature_grid';
    }

    public function name(): string
    {
        return 'Feature grid';
    }

    public function description(): string
    {
        return 'Cards with an icon, heading, short description and optional link.';
    }

    public function icon(): string
    {
        return 'heroicon-o-squares-plus';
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
            'items.*' => ['array:icon,title,description,link_label,link_url'],
            'items.*.icon' => ['nullable', Rule::in(Icons::accepted())],
            'items.*.title' => ['required', 'string', 'max:120'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
            'items.*.link_label' => ['nullable', 'string', 'max:60', 'required_with:items.*.link_url'],
            'items.*.link_url' => ['nullable', 'string', self::safeUrlRule()],
        ];
    }

    public function plainText(array $data): string
    {
        $items = array_map(fn ($item) => ($item['title'] ?? '').' '.($item['description'] ?? ''), $data['items'] ?? []);

        return trim(($data['heading'] ?? '').' '.($data['intro'] ?? '').' '.implode(' ', $items));
    }
}
