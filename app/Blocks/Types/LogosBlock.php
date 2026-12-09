<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\Concerns\HasButtons;
use App\Blocks\Concerns\ListsMedia;
use Illuminate\Validation\Rule;

class LogosBlock extends BlockType
{
    use HasButtons, ListsMedia;

    public function type(): string
    {
        return 'logos';
    }

    public function name(): string
    {
        return 'Client and partner logos';
    }

    public function description(): string
    {
        return 'A row or grid of logos, each with the organisation\'s name and an optional link.';
    }

    public function icon(): string
    {
        return 'heroicon-o-building-office-2';
    }

    public function variants(): array
    {
        return ['row', 'grid'];
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['variant' => 'row', 'heading' => null, 'grayscale' => true, 'logos' => []];
    }

    public function rules(): array
    {
        return [
            'variant' => ['required', Rule::in($this->variants())],
            'heading' => ['nullable', 'string', 'max:160'],
            'grayscale' => ['boolean'],
            'logos' => ['required', 'array', 'list', 'min:1', 'max:30'],
            'logos.*' => ['array:media_id,name,url'],
            'logos.*.media_id' => ['required', 'integer', 'min:1'],
            'logos.*.name' => ['required', 'string', 'max:120'],
            'logos.*.url' => ['nullable', 'string', 'max:2048', self::safeUrlRule()],
        ];
    }

    public function mediaReferences(array $data): array
    {
        return $this->listMedia($data, 'logos');
    }

    public function plainText(array $data): string
    {
        return $this->listText($data, 'logos', ['name']);
    }
}
