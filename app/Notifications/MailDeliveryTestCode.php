<?php

namespace App\Notifications;

use App\Services\Mail\MailDeliveryTest;
use App\Services\Website\SiteInfo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The test email sent from Site Settings › Email Clients. Typing its code
 * back in proves email really arrives, which email verification needs.
 */
class MailDeliveryTestCode extends Notification
{
    public function __construct(public readonly string $code) {}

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
            ->subject(__(':code is your :site test email code', ['code' => $this->code, 'site' => $site]))
            ->greeting(__('Email works'))
            ->line(__('This test email was sent from :site. Enter this code in Site Settings › Email Clients to finish the test:', ['site' => $site]))
            ->line('**'.$this->code.'**')
            ->line(__('The code works for :minutes minutes.', ['minutes' => MailDeliveryTest::MINUTES]));
    }
}
