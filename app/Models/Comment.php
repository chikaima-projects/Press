<?php

namespace App\Models;

use App\Enums\CommentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A comment on a blog post, by a signed-in member or (when allowed) a
 * visitor who gives a name and email. Replies go one level deep. Deleted
 * comments go to the trash first.
 *
 * @property int $id
 * @property int $post_id
 * @property int|null $parent_id
 * @property int|null $user_id
 * @property string $author_name
 * @property string|null $author_email
 * @property string $body
 * @property CommentStatus $status
 * @property Carbon|null $approved_at
 * @property Carbon $created_at
 */
class Comment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'post_id', 'parent_id', 'user_id', 'author_name', 'author_email', 'body', 'status',
        'ip_address', 'user_agent', 'fingerprint', 'approved_at', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => CommentStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Comment, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    /**
     * @param  Builder<Comment>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', CommentStatus::Approved);
    }

    /**
     * @param  Builder<Comment>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', CommentStatus::Pending);
    }

    public function isApproved(): bool
    {
        return $this->status === CommentStatus::Approved;
    }

    public function approve(?User $moderator): void
    {
        $this->forceFill(['status' => CommentStatus::Approved, 'approved_at' => now(), 'approved_by' => $moderator?->getKey()])->save();
    }

    public function markAs(CommentStatus $status, ?User $moderator = null): void
    {
        $status === CommentStatus::Approved
            ? $this->approve($moderator)
            : $this->forceFill(['status' => $status, 'approved_at' => null, 'approved_by' => null])->save();
    }
}
