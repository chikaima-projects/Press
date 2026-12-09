<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

/**
 * Blog posts chosen by a rule: the latest, featured ones, a hand-picked
 * list, one category, or posts related to the post being read. Only live,
 * public posts are ever shown, and nothing when the blog is turned off.
 */
class PostListBlock extends BlockType
{
    public const SOURCES = ['latest', 'featured', 'selected', 'category', 'related'];

    public const MAX_POSTS = 12;

    public function type(): string
    {
        return 'post_list';
    }

    public function name(): string
    {
        return 'Blog posts';
    }

    public function description(): string
    {
        return 'Latest, featured, hand-picked, category or related posts from the blog.';
    }

    public function icon(): string
    {
        return 'heroicon-o-newspaper';
    }

    public function variants(): array
    {
        return ['grid', 'list'];
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['variant' => 'grid', 'heading' => null, 'intro' => null, 'source' => 'latest', 'category_id' => null, 'post_ids' => [], 'count' => 3, 'show_more_link' => true];
    }

    public function rules(): array
    {
        return [
            'variant' => ['required', Rule::in($this->variants())],
            'heading' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:500'],
            'source' => ['required', Rule::in(self::SOURCES)],
            'category_id' => ['nullable', 'integer', 'min:1', 'required_if:source,category'],
            'post_ids' => ['nullable', 'array', 'list', 'max:'.self::MAX_POSTS, 'required_if:source,selected'],
            'post_ids.*' => ['integer', 'min:1', 'distinct'],
            'count' => ['required', 'integer', 'min:1', 'max:'.self::MAX_POSTS],
            'show_more_link' => ['boolean'],
        ];
    }

    public function plainText(array $data): string
    {
        return trim(($data['heading'] ?? '').' '.($data['intro'] ?? ''));
    }
}
