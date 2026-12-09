<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Content\ContentRevisions;
use App\Filament\Resources\PostResource;

class PostRevisions extends ContentRevisions
{
    protected static string $resource = PostResource::class;
}
