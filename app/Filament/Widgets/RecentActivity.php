<?php

namespace App\Filament\Widgets;

use App\Models\AuditEvent;
use App\Models\Media;
use App\Models\SiteDesign;
use App\Models\User;
use App\Models\VersionedModel;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RecentActivity extends TableWidget
{
    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent activity';

    public static function canView(): bool
    {
        return (bool) Auth::user()?->can('viewAny', AuditEvent::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(AuditEvent::query()->with('actor')->latest('id'))
            ->columns([
                TextColumn::make('action')
                    ->formatStateUsing(fn (string $state) => Str::of($state)->replace(['.', '_'], ' ')->ucfirst())
                    ->badge()
                    ->color(fn (string $state) => match (true) {
                        str_contains($state, 'published') => 'success',
                        str_contains($state, 'deleted'), str_contains($state, 'failed') => 'danger',
                        str_contains($state, 'scheduled') => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('subject')
                    ->label('Item')
                    ->state(fn (AuditEvent $record) => $this->subjectLabel($record))
                    ->limit(40),
                TextColumn::make('actor.name')->label('By')->placeholder('System'),
                TextColumn::make('created_at')->label('When')->since()->alignEnd()->color('gray'),
            ])
            ->paginated([8])
            ->defaultPaginationPageOption(8);
    }

    private function subjectLabel(AuditEvent $event): string
    {
        $subject = $event->subject;

        return match (true) {
            $subject instanceof VersionedModel => $subject->draft_title ?: 'Untitled',
            $subject instanceof Media => $subject->filename,
            $subject instanceof User => $subject->name,
            $subject instanceof SiteDesign => 'Website design',
            default => $event->subject_type ? Str::headline($event->subject_type) : '—',
        };
    }
}
