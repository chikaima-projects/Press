<?php

namespace App\Notifications;

use App\Filament\Resources\CommentResource;
use App\Models\Comment;
use App\Services\Website\SiteInfo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Tells moderators someone commented. Sent at most once every few minutes
 * (see Comments::notifyModerators), so it also says how many are waiting.
 */
class NewComment extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public Comment $comment, public int $waiting) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $site = app(SiteInfo::class)->name();
        $comment = $this->comment;
        $title = (string) ($comment->post->draft_title ?? 'a post');
        $heading = $comment->isApproved() ? 'New comment' : 'New comment waiting for approval';

        return (new MailMessage)
            ->subject(Str::limit("{$heading} on {$title} – {$site}", 150))
            ->view('mail.new-comment', [
                'comment' => $comment,
                'heading' => $heading,
                'title' => $title,
                'site' => $site,
                'waiting' => $this->waiting,
                'url' => CommentResource::getUrl('index'),
            ]);
    }

    public function failed(Throwable $e): void
    {
        Log::error('A new comment email could not be sent.', ['comment' => $this->comment->getKey(), 'error' => $e->getMessage()]);
    }
}
