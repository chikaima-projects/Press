<?php

namespace App\Notifications;

use App\Models\NewsletterSubscriber;
use App\Services\Website\SiteInfo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Double opt-in: asks a new newsletter subscriber to confirm their address.
 */
class ConfirmNewsletterSubscription extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public NewsletterSubscriber $subscriber) {}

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
            ->subject(__('Confirm your subscription to :site', ['site' => $site]))
            ->greeting(__('One more step'))
            ->line(__('Please confirm that you want to receive emails from :site.', ['site' => $site]))
            ->action(__('Confirm my subscription'), $this->subscriber->confirmUrl())
            ->line(__('The link works for :days days. If you did not sign up, ignore this email and nothing happens.', ['days' => NewsletterSubscriber::CONFIRM_DAYS]));
    }

    public function failed(Throwable $e): void
    {
        Log::error('A newsletter confirmation email could not be sent.', ['subscriber' => $this->subscriber->getKey(), 'error' => $e->getMessage()]);
    }
}
