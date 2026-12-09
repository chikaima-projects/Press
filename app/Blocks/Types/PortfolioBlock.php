<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\HasButtons;
use App\Blocks\Concerns\ListsMedia;
use Illuminate\Validation\Rule;

class PortfolioBlock extends BlockType
{
    use HasButtons, ListsMedia;

    public function type(): string
    {
        return 'portfolio';
    }

    public function name(): string
    {
        return 'Portfolio';
    }

    public function description(): string
    {
        return 'Projects with an image, title and category, with optional filter buttons by category.';
    }

    public function icon(): string
    {
        return 'heroicon-o-rectangle-group';
    }

    public function controls(): array
    {
        return ['anchor', 'alignment', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'intro' => null, 'columns' => 3, 'filters' => true, 'projects' => []];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:500'],
            'columns' => ['required', 'integer', Rule::in([2, 3, 4])],
            'filters' => ['boolean'],
            'projects' => ['required', 'array', 'list', 'min:1', 'max:48'],
            'projects.*' => ['array:media_id,title,category,description,link_url'],
            'projects.*.media_id' => ['required', 'integer', 'min:1'],
            'projects.*.title' => ['required', 'string', 'max:120'],
            'projects.*.category' => ['nullable', 'string', 'max:60'],
            'projects.*.description' => ['nullable', 'string', 'max:500'],
            'projects.*.link_url' => ['nullable', 'string', 'max:2048', self::safeUrlRule()],
        ];
    }

    public function mediaReferences(array $data): array
    {
        return $this->listMedia($data, 'projects');
    }

    public function plainText(array $data): string
    {
        return $this->listText($data, 'projects', ['title', 'category', 'description']);
    }
}
