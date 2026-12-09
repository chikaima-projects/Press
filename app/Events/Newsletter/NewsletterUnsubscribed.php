<?php

namespace App\Events\Newsletter;

use App\Models\NewsletterSubscriber;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Integration point for newsletter providers (Mailchimp, Brevo and the
 * like): listen for this to copy the change to the provider.
 */
class NewsletterUnsubscribed
{
    use Dispatchable;

    public function __construct(public readonly NewsletterSubscriber $subscriber) {}
}
