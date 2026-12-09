<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Services\Newsletter\NewsletterSubscriptions;
use App\Services\Website\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The links in newsletter emails. Both are signed; unsubscribing asks for a
 * click first, so link scanners in mail apps cannot unsubscribe anyone.
 */
class NewsletterController extends Controller
{
    public function __construct(
        private readonly NewsletterSubscriptions $newsletter,
        private readonly Seo $seo,
    ) {}

    public function confirm(Request $request, NewsletterSubscriber $subscriber): Response
    {
        $this->newsletter->confirm($subscriber);

        return $this->page($request, __('You are subscribed'), __('Thank you for confirming. You will hear from us soon.'));
    }

    public function unsubscribeForm(Request $request, NewsletterSubscriber $subscriber): Response
    {
        if ($subscriber->status === NewsletterSubscriber::UNSUBSCRIBED) {
            return $this->page($request, __('You are unsubscribed'), __('You will not get any more emails from us.'));
        }

        return $this->page($request, __('Unsubscribe'), __('Stop emails to :email?', ['email' => $subscriber->email]), $request->fullUrl());
    }

    public function unsubscribe(Request $request, NewsletterSubscriber $subscriber): Response
    {
        $this->newsletter->unsubscribe($subscriber);

        return $this->page($request, __('You are unsubscribed'), __('You will not get any more emails from us.'));
    }

    private function page(Request $request, string $title, string $message, ?string $unsubscribeUrl = null): Response
    {
        $this->seo->page(['title' => $title, 'noindex' => true, 'canonical' => url('/')]);

        return Inertia::render('website/newsletter', [
            'title' => $title,
            'message' => $message,
            'unsubscribe_url' => $unsubscribeUrl,
            'document_title' => $this->seo->title(),
        ])->withViewData(['seo' => $this->seo->toArray()])->toResponse($request);
    }
}
