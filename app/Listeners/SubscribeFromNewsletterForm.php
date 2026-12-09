<?php

namespace App\Listeners;

use App\Events\Forms\FormSubmitted;
use App\Services\Newsletter\NewsletterSubscriptions;

/**
 * A newsletter form's submission signs the email address up.
 */
class SubscribeFromNewsletterForm
{
    public function __construct(private readonly NewsletterSubscriptions $newsletter) {}

    public function handle(FormSubmitted $event): void
    {
        if ($event->form->kind !== 'newsletter') {
            return;
        }

        $fields = collect($event->submission->fields);
        $data = $event->submission->data;
        $email = $data[$fields->firstWhere('type', 'email')['key'] ?? ''] ?? null;
        $name = $data[$fields->firstWhere('type', 'text')['key'] ?? ''] ?? null;

        if (! is_string($email) || $email === '') {
            return;
        }

        $this->newsletter->subscribe($email, is_string($name) ? $name : null, $event->form, $event->submission->consent_text);
    }
}
