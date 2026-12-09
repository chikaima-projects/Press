<?php

namespace App\Filament\Resources\FormSubmissionResource\Pages;

use App\Filament\Resources\FormSubmissionResource;
use App\Models\FormSubmission;
use App\Services\Forms\SubmissionExport;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageSubmissions extends ManageRecords
{
    protected static string $resource = FormSubmissionResource::class;

    public function getSubheading(): ?string
    {
        return 'Personal data: export or delete what someone sent by searching for their name or email.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export as CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => app(SubmissionExport::class)->download(
                    $this->getFilteredSortedTableQuery()?->get() ?? [],
                    'form-submissions-'.now()->format('Y-m-d').'.csv',
                )),
        ];
    }

    public function getTabs(): array
    {
        return [
            'inbox' => Tab::make('Inbox')->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', 'archived')),
            'new' => Tab::make('New')
                ->badge(fn () => FormSubmission::query()->where('status', 'new')->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'new')),
            'archived' => Tab::make('Archived')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'archived')),
        ];
    }
}
