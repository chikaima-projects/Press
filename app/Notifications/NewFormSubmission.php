<?php

namespace App\Notifications;

use App\Filament\Resources\FormSubmissionResource;
use App\Models\FormSubmission;
use App\Services\Website\SiteInfo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Emails a form's recipients about a new submission. Queued; when sending
 * finally fails the submission is marked and the error logged, and the
 * submission itself stays.
 */
class NewFormSubmission extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public FormSubmission $submission) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $submission = $this->submission;
        $site = app(SiteInfo::class)->name();

        $message = (new MailMessage)
            ->subject(Str::limit("New {$submission->form_name} submission – {$site}", 150))
            ->view('mail.form-submission', [
                'submission' => $submission,
                'site' => $site,
                'url' => FormSubmissionResource::getUrl('index', ['tableAction' => 'view', 'tableActionRecord' => $submission->getKey()]),
            ]);

        // Replying goes to the visitor when the form asked for their email.
        $email = collect($submission->fields)->firstWhere('type', 'email');

        if ($email !== null && filter_var($submission->data[$email['key']] ?? null, FILTER_VALIDATE_EMAIL)) {
            $message->replyTo($submission->data[$email['key']]);
        }

        return $message;
    }

    public function failed(Throwable $e): void
    {
        self::recordFailure($this->submission, $e);
    }

    public static function recordFailure(FormSubmission $submission, Throwable $e): void
    {
        $submission->forceFill([
            'notification_status' => 'failed',
            'notification_error' => Str::limit($e->getMessage(), 497),
        ])->save();

        Log::error('A form submission email could not be sent.', [
            'submission' => $submission->getKey(),
            'form' => $submission->form_id,
            'error' => $e->getMessage(),
        ]);
    }
}
