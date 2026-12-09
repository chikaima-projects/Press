<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The searchable text of one live, public page or post (see SearchIndex).
 *
 * @property int $id
 * @property string $content_type
 * @property int $content_id
 * @property string $slug
 * @property string $title
 * @property string|null $excerpt
 * @property string|null $terms
 * @property string|null $body
 * @property Carbon|null $published_at
 */
class SearchDocument extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'content_id' => 'integer'];
    }
}
