<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

/**
 * Links to the headings in the page's text blocks. Filled in when the page
 * is shown, so it always matches the content.
 */
class TableOfContentsBlock extends BlockType
{
    public function type(): string
    {
        return 'table_of_contents';
    }

    public function name(): string
    {
        return 'Table of contents';
    }

    public function description(): string
    {
        return 'Links to the headings in this page\'s text, built automatically.';
    }

    public function icon(): string
    {
        return 'heroicon-o-list-bullet';
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'depth' => 3];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'depth' => ['required', 'integer', Rule::in([2, 3])],
        ];
    }
}
