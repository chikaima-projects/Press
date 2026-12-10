<?php

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\NewComment;
use App\Services\Comments\Comments;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use STS\FilamentImpersonate\Facades\Impersonation;

beforeEach(function () {
    $this->post = publishContent(Post::class, postInput());
    Cache::forget('comments:moderators-notified');
});

function verifiedCommenter(): User
{
    return User::factory()->create(['email_verified_at' => now()]);
}

test('a visitor cannot skip approval by reusing an approved visitor\'s email', function () {
    setSetting(Comments::GUESTS, 'true');
    setSetting(Comments::APPROVAL, 'first');
    Comment::query()->create(['post_id' => $this->post->id, 'author_name' => 'Ada', 'author_email' => 'ada@example.com', 'body' => 'Approved before', 'status' => CommentStatus::Approved]);

    $this->post('/blog/first-post/comments', ['body' => 'Pretending to be Ada', 'name' => 'Ada', 'email' => 'ada@example.com', 'token' => Crypt::encryptString((string) (time() - 10))]);

    expect(Comment::query()->latest('id')->first()->status)->toBe(CommentStatus::Pending);
});

test('staff signed in as a member cannot comment in their name', function () {
    $member = verifiedCommenter();
    $this->actingAs($member);
    Impersonation::shouldReceive('isImpersonating')->andReturn(true);

    $this->post('/blog/first-post/comments', ['body' => 'Not really me'])->assertForbidden();
    expect(Comment::query()->count())->toBe(0);
});

test('a moderator\'s reply is plain text and stays one level deep', function () {
    $top = Comment::query()->create(['post_id' => $this->post->id, 'author_name' => 'Ada', 'body' => 'Top', 'status' => CommentStatus::Approved]);
    $child = Comment::query()->create(['post_id' => $this->post->id, 'parent_id' => $top->id, 'author_name' => 'Bo', 'body' => 'Child', 'status' => CommentStatus::Approved]);

    $reply = app(Comments::class)->reply($child, cmsUser('editor'), "Thanks\u{0007}\n\n\n\nfor reading");

    expect($reply->parent_id)->toBe($top->id)
        ->and($reply->body)->toBe("Thanks\n\nfor reading")
        ->and($reply->isApproved())->toBeTrue();
});

test('commenters\' IP addresses and browsers are forgotten after 90 days, the comments stay', function () {
    $old = Comment::query()->create(['post_id' => $this->post->id, 'author_name' => 'Ada', 'body' => 'Old', 'status' => CommentStatus::Approved, 'ip_address' => '203.0.113.9', 'user_agent' => 'Firefox']);
    $old->forceFill(['created_at' => now()->subDays(91)])->save();
    $new = Comment::query()->create(['post_id' => $this->post->id, 'author_name' => 'Bo', 'body' => 'New', 'status' => CommentStatus::Approved, 'ip_address' => '203.0.113.10']);

    expect(app(Comments::class)->forgetOldDetails())->toBe(1)
        ->and($old->refresh()->ip_address)->toBeNull()
        ->and($old->user_agent)->toBeNull()
        ->and($old->body)->toBe('Old')
        ->and($new->refresh()->ip_address)->toBe('203.0.113.10');
});

test('moderators are emailed about a new comment, once for a burst', function () {
    Notification::fake();
    $editor = cmsUser('editor');
    $admin = cmsUser('admin');
    $author = cmsUser('author');

    $this->actingAs(verifiedCommenter())->post('/blog/first-post/comments', ['body' => 'First!']);
    $this->actingAs(verifiedCommenter())->post('/blog/first-post/comments', ['body' => 'Second!']);

    Notification::assertSentTo([$editor, $admin], NewComment::class, fn (NewComment $n) => $n->comment->body === 'First!' && $n->waiting === 1);
    Notification::assertNotSentTo($author, NewComment::class);
    // One email each for the burst of two comments.
    Notification::assertSentToTimes($editor, NewComment::class, 1);
    Notification::assertSentToTimes($admin, NewComment::class, 1);
});

test('no email for a moderator\'s own comment, or when the emails are switched off', function () {
    Notification::fake();
    cmsUser('editor');

    $this->actingAs(cmsUser('administrator'))->post('/blog/first-post/comments', ['body' => 'From the team']);

    setSetting(Comments::NOTIFY, 'false');
    $this->actingAs(verifiedCommenter())->post('/blog/first-post/comments', ['body' => 'Hello there']);

    Notification::assertNothingSent();
});

test('the email shows what was written as plain, escaped text', function () {
    $comment = Comment::query()->create(['post_id' => $this->post->id, 'author_name' => '<b>Eve</b>', 'author_email' => 'eve@example.com', 'body' => '<script>alert(1)</script> [click](https://evil.example)', 'status' => CommentStatus::Pending]);

    $html = (string) (new NewComment($comment, 1))->toMail(cmsUser('editor'))->render();

    expect($html)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->toContain('&lt;b&gt;Eve&lt;/b&gt;')
        ->not->toContain('<script>')
        ->not->toContain('href="https://evil.example"')
        ->toContain('1 comment is waiting for approval');
});
