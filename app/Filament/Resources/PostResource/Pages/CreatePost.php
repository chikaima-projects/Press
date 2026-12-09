<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Content\Concerns\CreatesContent;
use App\Filament\Resources\PostResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    use CreatesContent;

    protected static string $resource = PostResource::class;

    protected static bool $canCreateAnother = false;
}
