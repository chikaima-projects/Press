<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Content\Concerns\CreatesContent;
use App\Filament\Resources\PageResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    use CreatesContent;

    protected static string $resource = PageResource::class;

    protected static bool $canCreateAnother = false;
}
