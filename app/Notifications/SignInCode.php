<?php

namespace App\Notifications;

use App\Services\Auth\EmailSignIn;
use App\Services\Website\SiteInfo;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * An emailed sign-in: a short code to type in and a link to click. Sent
 * straight away (not queued): the person is waiting on the sign-in page.
 */
class SignInCode extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly string $url,
        public readonly bool $newAccount = false,
    ) {}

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
            ->subject(__(':code is your :site sign-in code', ['code' => $this->code, 'site' => $site]))
            ->greeting($this->newAccount ? __('Welcome to :site', ['site' => $site]) : __('Sign in to :site', ['site' => $site]))
            ->line(__('Enter this code on the sign-in page:'))
            ->line('**'.$this->code.'**')
            ->action($this->newAccount ? __('Create my account') : __('Sign in'), $this->url)
            ->line(__('The code and the button work once, for :minutes minutes. If you did not ask for this, ignore this email.', ['minutes' => EmailSignIn::MINUTES]));
    }
}
