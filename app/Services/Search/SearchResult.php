<?php

namespace App\Services\Search;

use Illuminate\Support\Carbon;

/**
 * One search hit, ready for the results page.
 */
final readonly class SearchResult
{
    public function __construct(
        public string $type,
        public int $id,
        public string $slug,
        public string $title,
        public ?string $snippet,
        public ?Carbon $publishedAt,
    ) {}
}
