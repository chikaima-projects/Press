<?php

namespace App\Filament\Widgets;

use App\Enums\DraftStatus;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\PostResource;
use App\Models\Page;
use App\Models\Post;
use App\Models\VersionedModel;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;

/**
 * Drafts waiting for review and content scheduled to go live.
 */
class ContentQueue extends TableWidget
{
    protected static ?int $sort = 6;

    protected static ?string $heading = 'Needs attention';

    public static function canView(): bool
    {
        $user = Auth::user();

        return (bool) ($user?->can('viewAny', Page::class) || $user?->can('viewAny', Post::class));
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Drafts awaiting review and scheduled publications.')
            ->records(fn () => $this->items())
            ->columns([
                TextColumn::make('title')->weight('medium')->limit(40)->url(fn (array $record) => $record['url']),
                TextColumn::make('type')->badge()->color('gray'),
                TextColumn::make('state')->badge()->color(fn (array $record) => $record['state'] === 'In review' ? 'warning' : 'info'),
                TextColumn::make('when')->label('')->alignEnd()->color('gray'),
            ])
            ->paginated(false)
            ->emptyStateHeading('Nothing waiting')
            ->emptyStateDescription('Drafts sent for review and scheduled content will show up here.')
            ->emptyStateIcon('heroicon-o-check-circle');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function items(): array
    {
        $items = [];

        foreach ([Page::class => PageResource::class, Post::class => PostResource::class] as $model => $resource) {
            if (! Auth::user()?->can('viewAny', $model)) {
                continue;
            }

            /** @var iterable<VersionedModel> $records */
            $records = $model::query()
                ->where(fn ($query) => $query->where('draft_status', DraftStatus::InReview)->orWhereNotNull('scheduled_at'))
                ->latest('updated_at')
                ->limit(8)
                ->get();

            foreach ($records as $record) {
                $scheduled = $record->scheduled_at !== null;
                $items[$model::contentType().$record->getKey()] = [
                    'title' => $record->draft_title ?: 'Untitled',
                    'type' => $model === Page::class ? 'Page' : 'Post',
                    'state' => $scheduled ? 'Scheduled' : 'In review',
                    'when' => $scheduled ? $record->scheduled_at->diffForHumans() : $record->updated_at?->diffForHumans(),
                    'url' => $resource::getUrl('edit', ['record' => $record]),
                    'sort' => $scheduled ? $record->scheduled_at->timestamp : $record->updated_at?->timestamp,
                ];
            }
        }

        uasort($items, fn ($a, $b) => $b['sort'] <=> $a['sort']);

        return array_slice($items, 0, 8, true);
    }
}
