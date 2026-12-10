{{-- New comment email. Everything the commenter wrote is escaped and never turned into links. --}}
@php
    /** @var \App\Models\Comment $comment */
@endphp
<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0f172a;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;">
        <p style="margin:0 0 4px;font-size:13px;color:#475569;">{{ $site }}</p>
        <h1 style="margin:0 0 4px;font-size:20px;">{{ $heading }}</h1>
        <p style="margin:0 0 16px;font-size:14px;color:#475569;">On “{{ $title }}”</p>

        <div style="border-left:3px solid #c4b5fd;padding:4px 0 4px 12px;">
            <p style="margin:0 0 6px;font-size:14px;font-weight:600;">
                {{ $comment->author_name }}
                <span style="font-weight:400;color:#475569;">{{ $comment->user_id ? '(member)' : '(visitor)' }}</span>
            </p>
            <p style="margin:0;font-size:14px;white-space:pre-wrap;">{{ \Illuminate\Support\Str::limit($comment->body, 1000) }}</p>
        </div>

        @if ($waiting > 0)
            <p style="margin:16px 0 0;font-size:14px;color:#92400e;">
                {{ $waiting === 1 ? '1 comment is' : $waiting.' comments are' }} waiting for approval.
            </p>
        @endif

        <p style="margin:20px 0 0;">
            <a href="{{ $url }}" style="display:inline-block;background:#7c3aed;color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:8px;font-weight:600;font-size:14px;">Open comments</a>
        </p>
        <p style="margin:16px 0 0;font-size:12px;color:#64748b;">
            You get this because you can moderate comments. At most one email is sent every {{ \App\Services\Comments\Comments::NOTIFY_EVERY_MINUTES }} minutes. Turn these emails off in Posts › Comments › Settings.
        </p>
    </div>
</body>
</html>
