<?php

namespace App\Listeners;

use App\Notifications\NewFormSubmission;
use Illuminate\Notifications\Events\NotificationSent;

/**
 * Notes on the submission that its email went out.
 */
class MarkFormNotificationSent
{
    public function handle(NotificationSent $event): void
    {
        if ($event->notification instanceof NewFormSubmission) {
            $event->notification->submission->forceFill(['notification_status' => 'sent', 'notification_error' => null])->save();
        }
    }
}
