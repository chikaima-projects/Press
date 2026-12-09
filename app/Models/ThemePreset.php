<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A theme an administrator saved for reuse.
 *
 * @property int $id
 * @property string $name
 * @property array<string, mixed> $theme
 * @property int|null $created_by
 */
class ThemePreset extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'theme' => 'array',
    ];
}
