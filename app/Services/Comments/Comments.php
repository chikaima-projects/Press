<?php

namespace App\Services\Comments;

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewComment;
use App\Services\Forms\FormSubmitter;
use App\Support\Features;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use STS\FilamentImpersonate\Facades\Impersonation;
use Throwable;

/**
 * Comments on blog posts. Switched on for the whole site in Site Settings
 * (or Comments › Settings) and per post on the post form. Members comment
 * when signed in; visitors only when the site allows it. New comments wait
 * for approval unless the site says otherwise; moderators' own comments are
 * approved straight away.
 *
 * Spam protection: a hidden honeypot field, a minimum time between the form
 * being shown and sent, rate limiting (the "comments" limiter), a length
 * limit and ignoring repeats.
 */
class Comments
{
    public const ABILITY = 'moderate_comments';

    /** "all": approve every comment; "first": approve a person's first, then trust them; "none": show straight away. */
    public const APPROVAL = 'comments.approval';

    /** Whether visitors without an account may comment (name and email). */
    public const GUESTS = 'comments.guests';

    /** Whether moderators get an email when someone comments. */
    public const NOTIFY = 'comments.notify';

    /** At most one email to moderators in this many minutes. */
    public const NOTIFY_EVERY_MINUTES = 15;

    public const APPROVAL_OPTIONS = [
        'all' => 'Approve every comment before it shows',
        'first' => 'Approve a member\'s first comment, then show theirs straight away (visitors always wait)',
        'none' => 'Show comments straight away',
    ];

    public const MAX_LENGTH = 3000;

    /** IP addresses and browsers are kept this long, to deal with spam, then forgotten. */
    public const KEEP_DETAILS_DAYS = 90;

    private const MIN_SECONDS = 3;

    private const DUPLICATE_MINUTES = 10;

    public function enabled(): bool
    {
        return Features::enabled(Features::COMMENTS);
    }

    public function openOn(Post $post): bool
    {
        return $this->enabled() && $post->comments_enabled;
    }

    public function guestsAllowed(): bool
    {
        return Setting::getBooleanValue(self::GUESTS, false);
    }

    public function approval(): string
    {
        $value = Setting::getValue(self::APPROVAL);

        return is_string($value) && array_key_exists($value, self::APPROVAL_OPTIONS) ? $value : 'all';
    }

    public function canComment(Post $post, ?User $user): bool
    {
        // Staff signed in as a member must not post in that member's name.
        if ($user !== null && Impersonation::isImpersonating()) {
            return false;
        }

        return $this->openOn($post) && ($user !== null || $this->guestsAllowed());
    }

    public function notifies(): bool
    {
        return Setting::getBooleanValue(self::NOTIFY, true);
    }

    /**
     * Email everyone who may moderate comments, at most once every
     * NOTIFY_EVERY_MINUTES, so a burst of comments (or spam) sends one email.
     */
    public function notifyModerators(Comment $comment): void
    {
        if (! $this->notifies() || ! Cache::add('comments:moderators-notified', true, now()->addMinutes(self::NOTIFY_EVERY_MINUTES))) {
            return;
        }

        try {
            $moderators = $this->moderators();

            if ($moderators->isNotEmpty()) {
                Notification::send($moderators, new NewComment($comment->loadMissing('post'), Comment::query()->pending()->count()));
            }
        } catch (Throwable $e) {
            // The comment is saved either way.
            Log::warning('Moderators could not be told about a new comment.', ['comment' => $comment->getKey(), 'error' => $e->getMessage()]);
        }
    }

    /**
     * People who may moderate comments: by permission (directly or through a role) and super admins.
     *
     * @return Collection<int, User>
     */
    public function moderators(): Collection
    {
        $byPermission = rescue(fn () => User::permission(self::ABILITY)->get(), new Collection, false);

        return $byPermission
            ->merge(User::role(User::superAdminRoleName())->get())
            ->unique('id')
            ->filter(fn (User $user) => filled($user->email))
            ->values();
    }

    public function canModerate(?User $user): bool
    {
        return $user !== null && $user->can(self::ABILITY);
    }

    /**
     * A signed time stamp printed with the form, checked when it comes back.
     */
    public function token(): string
    {
        return Crypt::encryptString((string) time());
    }

    /**
     * Store a comment. Returns null when it was quietly dropped as spam.
     *
     * @throws ValidationException
     */
    public function submit(Post $post, ?User $user, Request $request): ?Comment
    {
        if (filled($request->input(FormSubmitter::HONEYPOT)) || ($user === null && ! $this->humanTiming($request->input('token')))) {
            return null;
        }

        $rules = [
            'body' => ['required', 'string', 'min:2', 'max:'.self::MAX_LENGTH],
            'parent_id' => ['nullable', 'integer'],
        ];

        if ($user === null) {
            $rules['name'] = ['required', 'string', 'max:80'];
            $rules['email'] = ['required', 'email', 'max:255'];
        }

        $data = Validator::make($request->only(['body', 'parent_id', 'name', 'email']), $rules, [], [
            'body' => 'comment',
        ])->validate();

        $parent = $this->parent($post, $data['parent_id'] ?? null);
        $body = $this->clean((string) $data['body']);
        $name = $user !== null ? $user->name : Str::limit(trim((string) $data['name']), 80, '');
        $email = $user !== null ? null : Str::lower(trim((string) $data['email']));
        $fingerprint = hash('sha256', $post->getKey().'|'.($user?->getKey() ?? $email).'|'.$body);

        $repeat = Comment::query()
            ->where('post_id', $post->getKey())
            ->where('fingerprint', $fingerprint)
            ->where('created_at', '>=', now()->subMinutes(self::DUPLICATE_MINUTES))
            ->first();

        if ($repeat !== null) {
            return $repeat;
        }

        $comment = new Comment([
            'post_id' => $post->getKey(),
            'parent_id' => $parent?->getKey(),
            'user_id' => $user?->getKey(),
            'author_name' => $name,
            'author_email' => $email,
            'body' => $body,
            'status' => CommentStatus::Pending,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 252, ''),
            'fingerprint' => $fingerprint,
        ]);

        $comment->save();

        if ($this->approvedStraightAway($user)) {
            $comment->approve($this->canModerate($user) ? $user : null);
        }

        if (! $this->canModerate($user)) {
            $this->notifyModerators($comment);
        }

        return $comment;
    }

    /**
     * What visitors see under a post: approved comments with their replies,
     * oldest first, plus the viewer's own comments that wait for approval.
     *
     * @return list<array<string, mixed>>
     */
    public function thread(Post $post, ?User $viewer): array
    {
        $comments = Comment::query()
            ->where('post_id', $post->getKey())
            ->where(fn ($query) => $query->approved()->when($viewer, fn ($q) => $q->orWhere(fn ($own) => $own->pending()->where('user_id', $viewer->getKey()))))
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(500)
            ->get();

        $replies = $comments->whereNotNull('parent_id')->groupBy('parent_id');

        return $comments->whereNull('parent_id')
            ->map(fn (Comment $comment) => [
                ...$this->present($comment, $post, $viewer),
                'replies' => $replies->get($comment->getKey(), collect())
                    ->map(fn (Comment $reply) => $this->present($reply, $post, $viewer))
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * A moderator's reply from the admin, published straight away. Replies
     * stay one level deep.
     */
    public function reply(Comment $comment, User $moderator, string $body): Comment
    {
        $reply = Comment::query()->create([
            'post_id' => $comment->post_id,
            'parent_id' => $comment->parent_id ?? $comment->getKey(),
            'user_id' => $moderator->getKey(),
            'author_name' => $moderator->name,
            'body' => $this->clean($body),
            'status' => CommentStatus::Pending,
        ]);
        $reply->approve($moderator);

        return $reply;
    }

    /**
     * Plain text as stored: control characters removed, at most two blank lines in a row.
     */
    public function clean(string $body): string
    {
        $body = (string) preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", $body));

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $body));
    }

    /**
     * Forget the IP address and browser of comments older than
     * KEEP_DETAILS_DAYS. The comments themselves stay.
     */
    public function forgetOldDetails(): int
    {
        return Comment::withTrashed()
            ->where('created_at', '<', now()->subDays(self::KEEP_DETAILS_DAYS))
            ->where(fn ($q) => $q->whereNotNull('ip_address')->orWhereNotNull('user_agent'))
            ->update(['ip_address' => null, 'user_agent' => null]);
    }

    public function approvedCount(Post $post): int
    {
        return Comment::query()->where('post_id', $post->getKey())->approved()->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Comment $comment, Post $post, ?User $viewer): array
    {
        $mine = $viewer !== null && $comment->user_id === $viewer->getKey();

        return [
            'id' => $comment->getKey(),
            'author' => $comment->author_name,
            'initials' => Str::upper(Str::substr(Str::of($comment->author_name)->explode(' ')->map(fn (string $part) => Str::substr($part, 0, 1))->implode(''), 0, 2)),
            'is_author' => $comment->user_id !== null && $comment->user_id === $post->getAttribute('author_id'),
            'body' => $comment->body,
            'at' => $comment->created_at->toIso8601String(),
            'pending' => ! $comment->isApproved(),
            'mine' => $mine,
            'can_delete' => $mine,
        ];
    }

    /**
     * Replies attach to a top-level comment: a reply to a reply joins the
     * same thread.
     */
    private function parent(Post $post, mixed $id): ?Comment
    {
        if (! is_numeric($id)) {
            return null;
        }

        $parent = Comment::query()->where('post_id', $post->getKey())->approved()->find((int) $id);

        if ($parent === null) {
            throw ValidationException::withMessages(['parent_id' => __('That comment can no longer be replied to.')]);
        }

        return $parent->parent_id !== null ? $parent->parent()->first() : $parent;
    }

    private function approvedStraightAway(?User $user): bool
    {
        if ($this->canModerate($user)) {
            return true;
        }

        return match ($this->approval()) {
            'none' => true,
            // Only members earn trust: a visitor's email address is not checked, so anyone could reuse it.
            'first' => $user !== null && Comment::query()->approved()->where('user_id', $user->getKey())->exists(),
            default => false,
        };
    }

    private function humanTiming(mixed $token): bool
    {
        try {
            $shownAt = (int) Crypt::decryptString((string) $token);
        } catch (Throwable) {
            return false;
        }

        return time() - $shownAt >= self::MIN_SECONDS && time() - $shownAt < 86400;
    }
}
