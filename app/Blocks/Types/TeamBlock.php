<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\ListsMedia;
use App\Services\Design\DesignDocument;
use Illuminate\Validation\Rule;

class TeamBlock extends BlockType
{
    use ListsMedia;

    public function type(): string
    {
        return 'team';
    }

    public function name(): string
    {
        return 'Team members';
    }

    public function description(): string
    {
        return 'People with a photo, role, short bio and profile links.';
    }

    public function icon(): string
    {
        return 'heroicon-o-user-group';
    }

    public function controls(): array
    {
        return ['anchor', 'alignment', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'intro' => null, 'columns' => 3, 'members' => []];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:500'],
            'columns' => ['required', 'integer', Rule::in([2, 3, 4])],
            'members' => ['required', 'array', 'list', 'min:1', 'max:48'],
            'members.*' => ['array:media_id,name,role,bio,links'],
            'members.*.media_id' => ['nullable', 'integer', 'min:1'],
            'members.*.name' => ['required', 'string', 'max:120'],
            'members.*.role' => ['nullable', 'string', 'max:120'],
            'members.*.bio' => ['nullable', 'string', 'max:600'],
            'members.*.links' => ['nullable', 'array', 'list', 'max:4'],
            'members.*.links.*' => ['array:network,url'],
            'members.*.links.*.network' => ['required', Rule::in(array_keys(DesignDocument::SOCIAL_NETWORKS))],
            'members.*.links.*.url' => ['required', 'string', 'max:2048', 'url:https,http'],
        ];
    }

    public function mediaReferences(array $data): array
    {
        return $this->listMedia($data, 'members');
    }

    public function plainText(array $data): string
    {
        return $this->listText($data, 'members', ['name', 'role', 'bio']);
    }
}
