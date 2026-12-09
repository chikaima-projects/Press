<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\Filament\Content\Concerns\EditsContent;
use App\Filament\Resources\PostResource;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    use EditsContent;

    protected static string $resource = PostResource::class;
}
