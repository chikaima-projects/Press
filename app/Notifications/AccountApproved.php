<?php

namespace App\Notifications;

use App\Services\Website\SiteInfo;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells someone on the waiting list that their account was approved.
 */
class AccountApproved extends Notification
{
    use Queueable;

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

        return (new MailMessage)
            ->subject(__('Your :site account is ready', ['site' => $site]))
            ->greeting(__('You are in!'))
            ->line(__('Your account on :site has been approved. You can sign in now.', ['site' => $site]))
            ->action(__('Sign in'), route('login'));
    }
}
