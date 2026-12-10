<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One public page view (see App\Services\Analytics\VisitTracker).
 *
 * @property int $id
 * @property string $path
 * @property string $visitor
 * @property string|null $referrer_host
 * @property string $device
 * @property Carbon $created_at
 */
class PageView extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];
}
