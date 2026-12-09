<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\HasButtons;
use Illuminate\Validation\Rule;

class CallToActionBlock extends BlockType
{
    use HasButtons;

    public function type(): string
    {
        return 'call_to_action';
    }

    public function name(): string
    {
        return 'Call to action';
    }

    public function description(): string
    {
        return 'A short heading and text that point visitors to one or two buttons.';
    }

    public function icon(): string
    {
        return 'heroicon-o-megaphone';
    }

    public function variants(): array
    {
        return ['centered', 'split'];
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['variant' => 'centered', 'heading' => '', 'text' => null, 'buttons' => []];
    }

    public function rules(): array
    {
        return [
            'variant' => ['required', Rule::in($this->variants())],
            'heading' => ['required', 'string', 'max:160'],
            'text' => ['nullable', 'string', 'max:500'],
            ...$this->buttonRules(min: 1),
        ];
    }

    public function plainText(array $data): string
    {
        return trim(($data['heading'] ?? '').' '.($data['text'] ?? ''));
    }
}
