<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Services\Forms\FormSubmitter;
use App\Services\Newsletter\NewsletterSubscriptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Receives a website form. Rate limited per visitor (the "form-submissions"
 * limiter); a disabled or deleted form is not found.
 */
class FormSubmissionController extends Controller
{
    public function __invoke(Request $request, FormSubmitter $submitter, int $form): RedirectResponse
    {
        $model = Form::query()->where('is_enabled', true)->findOrFail($form);

        $submitter->submit($model, $request);

        return back()->with('form_submitted', [
            'form' => $model->getKey(),
            'message' => $model->success_message ?: match (true) {
                $model->kind !== 'newsletter' => __('Thank you. Your message has been sent.'),
                app(NewsletterSubscriptions::class)->doubleOptIn() => __('Almost done: check your inbox to confirm your subscription.'),
                default => __('Thank you. You are subscribed.'),
            },
        ]);
    }
}
