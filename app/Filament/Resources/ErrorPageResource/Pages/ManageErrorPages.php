<?php

namespace App\Filament\Resources\ErrorPageResource\Pages;

use App\Filament\Resources\ErrorPageResource;
use App\Models\ErrorPage;
use Filament\Resources\Pages\ManageRecords;

class ManageErrorPages extends ManageRecords
{
    protected static string $resource = ErrorPageResource::class;

    public function mount(): void
    {
        // The pages always exist: any missing one is made with its default text.
        ErrorPage::ensureAll();

        parent::mount();
    }

    public function getSubheading(): string
    {
        return 'Shown when a visitor reaches a missing, private or broken page. Edit the text; they cannot be deleted.';
    }
}
