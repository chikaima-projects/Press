<?php

namespace App\Enums;

enum ContentVisibility: string
{
    /** Reachable by URL and eligible for listings, search and indexing. */
    case Public = 'public';

    /** Reachable by URL but excluded from listings, search, sitemap and RSS. Not confidential. */
    case Unlisted = 'unlisted';

    /** Requires a password before the content is shown. Never listed or indexed. */
    case Password = 'password';

    /** Only visible to authorised signed-in users. */
    case Private = 'private';

    public function isListed(): bool
    {
        return $this === self::Public;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
