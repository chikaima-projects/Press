<?php

namespace Database\Factories;

use App\Enums\MediaVisibility;
use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Creates media rows without files, for tests that only need references.
 *
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'disk' => 'public',
            'path' => 'media/test/'.Str::lower((string) Str::ulid()).'.jpg',
            'filename' => 'photo.jpg',
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'size' => 1024,
            'width' => 800,
            'height' => 600,
            'visibility' => MediaVisibility::Public,
        ];
    }
}
