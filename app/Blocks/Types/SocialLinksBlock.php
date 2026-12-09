<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Services\Design\DesignDocument;
use Illuminate\Validation\Rule;

/**
 * Links to social media profiles. "site" uses the links saved in the
 * footer design.
 */
class SocialLinksBlock extends BlockType
{
    public function type(): string
    {
        return 'social_links';
    }

    public function name(): string
    {
        return 'Social media links';
    }

    public function description(): string
    {
        return 'Icons or buttons linking to your social media profiles.';
    }

    public function icon(): string
    {
        return 'heroicon-o-share';
    }

    public function variants(): array
    {
        return ['icons', 'buttons'];
    }

    public function controls(): array
    {
        return ['anchor', 'alignment', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['variant' => 'icons', 'heading' => null, 'source' => 'site', 'links' => []];
    }

    public function rules(): array
    {
        return [
            'variant' => ['required', Rule::in($this->variants())],
            'heading' => ['nullable', 'string', 'max:160'],
            'source' => ['required', Rule::in(ContactDetailsBlock::SOURCES)],
            'links' => ['nullable', 'array', 'list', 'max:12'],
            'links.*' => ['array:network,url'],
            'links.*.network' => ['required', Rule::in(array_keys(DesignDocument::SOCIAL_NETWORKS))],
            'links.*.url' => ['required', 'string', 'max:2048', 'url:https,http'],
        ];
    }

    public function validateData(array $data): array
    {
        return ($data['source'] ?? null) === 'custom' && empty($data['links'])
            ? ['links' => 'Add at least one link, or use the links from the footer.']
            : [];
    }
}
