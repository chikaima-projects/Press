<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\HasButtons;

class AuthorBlock extends BlockType
{
    use HasButtons;

    public function type(): string
    {
        return 'author';
    }

    public function name(): string
    {
        return 'Author information';
    }

    public function description(): string
    {
        return 'A short profile of the writer with a photo, role, bio and a link.';
    }

    public function icon(): string
    {
        return 'heroicon-o-user-circle';
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'name' => '', 'role' => null, 'bio' => null, 'media_id' => null, 'link_label' => null, 'link_url' => null];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'media_id' => ['nullable', 'integer', 'min:1'],
            'link_label' => ['nullable', 'string', 'max:60', 'required_with:link_url'],
            'link_url' => ['nullable', 'string', self::safeUrlRule()],
        ];
    }

    public function mediaReferences(array $data): array
    {
        return is_int($data['media_id'] ?? null) ? ['media_id' => $data['media_id']] : [];
    }

    public function plainText(array $data): string
    {
        return trim(($data['name'] ?? '').' '.($data['role'] ?? '').' '.($data['bio'] ?? ''));
    }
}
