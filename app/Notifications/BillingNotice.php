<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A short billing email: payment confirmed or rejected, renewal due,
 * subscription ended. One line of text and a button.
 */
class BillingNotice extends Notification
{
    use Queueable;

    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public readonly string $subject,
        public readonly array $lines,
        public readonly ?string $actionLabel = null,
        public readonly ?string $actionUrl = null,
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
        $message = (new MailMessage)
            ->subject($this->subject.' – '.(Setting::getValue('site.name') ?: config('app.name')))
            ->greeting('Hello '.($notifiable->name ?? '').',');

        foreach ($this->lines as $line) {
            $message->line($line);
        }

        if ($this->actionLabel !== null && $this->actionUrl !== null) {
            $message->action($this->actionLabel, $this->actionUrl);
        }

        return $message;
    }
}
