<?php

namespace App\Filament\Resources\ReusableSectionResource\Pages;

use App\Filament\Resources\ReusableSectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReusableSections extends ListRecords
{
    protected static string $resource = ReusableSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New section')];
    }
}
