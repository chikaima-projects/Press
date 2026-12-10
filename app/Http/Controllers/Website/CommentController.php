<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Services\Comments\Comments;
use App\Services\Website\ContentAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Leaving a comment on a post, and members removing their own.
 */
class CommentController extends Controller
{
    public function __construct(private readonly Comments $comments) {}

    public function store(Request $request, string $slug): RedirectResponse
    {
        $post = Post::query()->live()->with('publishedVersion')->where('published_slug', $slug)->first();

        abort_if($post === null || $post->publishedVersion === null, 404);
        // Only people who may read the post may comment on it.
        abort_unless(app(ContentAccess::class)->decide($request, $post, $post->publishedVersion) === ContentAccess::ALLOWED, 403);
        abort_unless($this->comments->canComment($post, $request->user()), 403);

        $comment = $this->comments->submit($post, $request->user(), $request);

        $message = match (true) {
            $comment === null, ! $comment->isApproved() => __('Thanks! Your comment will appear once it is approved.'),
            default => __('Your comment is published.'),
        };

        return back()->with('status', $message);
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        abort_unless($comment->user_id !== null && $comment->user_id === $request->user()?->getKey(), 403);

        // Moved to the trash: moderators can still restore it.
        $comment->delete();

        return back()->with('status', __('Your comment was removed.'));
    }
}
