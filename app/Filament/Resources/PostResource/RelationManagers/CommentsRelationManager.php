<?php

namespace App\Filament\Resources\PostResource\RelationManagers;

use App\Filament\Comments\CommentTable;
use App\Models\Comment;
use App\Models\Post;
use App\Services\Comments\Comments;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Every comment on the post, at the bottom of its edit page.
 */
class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    protected static ?string $title = 'Comments';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-chat-bubble-left-right';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Post && (bool) auth()->user()?->can('viewAny', Comment::class);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = Comment::query()->where('post_id', $ownerRecord->getKey())->count();

        return $count > 0 ? (string) $count : null;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        /** @var Post $post */
        $post = $this->getOwnerRecord();
        $comments = app(Comments::class);

        return CommentTable::configure($table, showPost: false)
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([SoftDeletingScope::class])->with(['post', 'parent']))
            ->description(match (true) {
                ! $comments->enabled() => 'Comments are switched off for the whole website, so visitors do not see these.',
                ! $post->comments_enabled => 'Comments are turned off for this post, so visitors do not see these.',
                default => null,
            })
            ->emptyStateDescription('Comments people leave on this post appear here.');
    }
}
