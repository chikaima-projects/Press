<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Content\Concerns\EditsContent;
use App\Filament\Resources\PageResource;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use EditsContent;

    protected static string $resource = PageResource::class;
}
