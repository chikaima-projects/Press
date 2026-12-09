<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\HasButtons;
use App\Blocks\Icons;
use Illuminate\Validation\Rule;

class AnnouncementBlock extends BlockType
{
    use HasButtons;

    public const TONES = ['brand', 'info', 'success', 'warning'];

    public function type(): string
    {
        return 'announcement';
    }

    public function name(): string
    {
        return 'Announcement banner';
    }

    public function description(): string
    {
        return 'A short notice in a coloured bar, with an optional link. Visitors can close it.';
    }

    public function icon(): string
    {
        return 'heroicon-o-megaphone';
    }

    public function controls(): array
    {
        return ['anchor', 'visibility'];
    }

    public function defaults(): array
    {
        return ['text' => '', 'tone' => 'brand', 'icon' => null, 'link_label' => null, 'link_url' => null, 'dismissible' => true];
    }

    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:300'],
            'tone' => ['required', Rule::in(self::TONES)],
            'icon' => ['nullable', Rule::in(Icons::accepted())],
            'link_label' => ['nullable', 'string', 'max:60', 'required_with:link_url'],
            'link_url' => ['nullable', 'string', self::safeUrlRule()],
            'dismissible' => ['boolean'],
        ];
    }

    public function plainText(array $data): string
    {
        return (string) ($data['text'] ?? '');
    }
}
