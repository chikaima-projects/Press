<?php

namespace App\Models;

use App\Models\Concerns\HasContentVersions;
use App\Models\Contracts\VersionedContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A website page served at /{slug}. Content is versioned; see
 * App\Services\Content for how drafts are saved and published.
 */
class Page extends Model implements VersionedContent
{
    use HasContentVersions, SoftDeletes;

    protected $guarded = ['*'];

    public static function contentType(): string
    {
        return 'page';
    }

    public function syncPublishedRelations(?ContentVersion $version): void
    {
        //
    }
}
