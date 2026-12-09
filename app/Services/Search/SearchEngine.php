<?php

namespace App\Services\Search;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Public site search. The default (DatabaseSearch) needs nothing beyond the
 * database; bind another implementation in a service provider to use a
 * dedicated search service instead.
 */
interface SearchEngine
{
    /**
     * @param  list<string>  $types  Content types to search ("page", "post").
     * @return LengthAwarePaginator<int, SearchResult>
     */
    public function search(string $query, int $perPage, int $page, array $types): LengthAwarePaginator;
}
