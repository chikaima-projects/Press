<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

class SpacerBlock extends BlockType
{
    public function type(): string
    {
        return 'spacer';
    }

    public function name(): string
    {
        return 'Spacer and divider';
    }

    public function description(): string
    {
        return 'Vertical space between blocks, with an optional dividing line.';
    }

    public function icon(): string
    {
        return 'heroicon-o-minus';
    }

    public function controls(): array
    {
        return ['width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['size' => 'md', 'divider' => 'none'];
    }

    public function rules(): array
    {
        return [
            'size' => ['required', Rule::in(['xs', 'sm', 'md', 'lg', 'xl'])],
            'divider' => ['required', Rule::in(['none', 'line', 'dashed', 'dotted'])],
        ];
    }
}
