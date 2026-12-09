<?php

namespace App\Services\Forms;

use App\Events\Forms\FormSubmitted;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Notifications\NewFormSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Checks and stores what a visitor sends through a form, then emails the
 * form's recipients. The submission is saved first, so a failed email
 * never loses it.
 *
 * Spam protection: a hidden honeypot field, a minimum time between the form
 * being shown and sent, the optional CAPTCHA, a size limit, rate limiting
 * (the "form-submissions" limiter) and ignoring repeats of the same answers.
 */
class FormSubmitter
{
    /** Hidden field that people never fill in. */
    public const HONEYPOT = 'website_url';

    /** Seconds a person needs at least to fill in a form. */
    private const MIN_SECONDS = 2;

    /** The same answers sent again within this many minutes are not stored twice. */
    private const DUPLICATE_MINUTES = 10;

    /** Largest stored answers, in bytes of JSON. */
    public const MAX_PAYLOAD = 20000;

    public function __construct(private readonly Captcha $captcha) {}

    /**
     * A signed time stamp printed with the form, checked when it comes back.
     */
    public function token(): string
    {
        return Crypt::encryptString((string) time());
    }

    /**
     * Returns the stored submission, or null when the request was quietly
     * dropped as spam (the visitor still sees the success message).
     *
     * @throws ValidationException
     */
    public function submit(Form $form, Request $request): ?FormSubmission
    {
        if (filled($request->input(self::HONEYPOT)) || ! $this->humanTiming($request->input('token'))) {
            return null;
        }

        if ($form->use_captcha && $this->captcha->enabled() && ! $this->captcha->verify($request->string('captcha')->value())) {
            throw ValidationException::withMessages(['captcha' => __('Please confirm you are not a robot, then send the form again.')]);
        }

        $answers = Validator::make(
            ['fields' => (array) $request->input('fields', [])],
            FormFields::answerRules($form),
            [],
            FormFields::answerAttributes($form),
        )->validate()['fields'] ?? [];

        $data = FormFields::clean($form, (array) $answers);

        if (strlen((string) json_encode($data)) > self::MAX_PAYLOAD) {
            throw ValidationException::withMessages(['fields' => __('That is too much text to send. Please shorten your message.')]);
        }

        $fingerprint = hash('sha256', $form->getKey().'|'.json_encode($data));

        $duplicate = FormSubmission::query()
            ->where('form_id', $form->getKey())
            ->where('fingerprint', $fingerprint)
            ->where('created_at', '>=', now()->subMinutes(self::DUPLICATE_MINUTES))
            ->first();

        if ($duplicate !== null) {
            return $duplicate;
        }

        $consent = collect($form->fields)->firstWhere('type', 'consent');

        $submission = DB::transaction(function () use ($form, $data, $fingerprint, $consent, $request): FormSubmission {
            $submission = FormSubmission::query()->create([
                'form_id' => $form->getKey(),
                'form_name' => $form->name,
                'form_version' => $form->version,
                'fields' => FormFields::snapshot($form),
                'data' => $data,
                'status' => 'new',
                'consented_at' => $consent !== null && ($data[$consent['key']] ?? false) ? now() : null,
                'consent_text' => $consent !== null ? Str::limit($consent['label'], 497) : null,
                'page_url' => $this->pagePath($request->input('page')),
                'fingerprint' => $fingerprint,
                'notification_status' => $form->notify_emails ? 'pending' : 'none',
            ]);

            FormSubmitted::dispatch($form, $submission);

            return $submission;
        });

        $this->notify($form, $submission);

        return $submission;
    }

    private function notify(Form $form, FormSubmission $submission): void
    {
        $recipients = array_values(array_filter((array) $form->notify_emails, fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)));

        if ($recipients === []) {
            return;
        }

        try {
            Notification::route('mail', $recipients)->notify(new NewFormSubmission($submission));
        } catch (Throwable $e) {
            NewFormSubmission::recordFailure($submission, $e);
        }
    }

    private function humanTiming(mixed $token): bool
    {
        try {
            $shownAt = (int) Crypt::decryptString((string) $token);
        } catch (Throwable) {
            return false;
        }

        return time() - $shownAt >= self::MIN_SECONDS;
    }

    /**
     * The website path the form was sent from, for context in the admin.
     */
    private function pagePath(mixed $path): ?string
    {
        if (! is_string($path) || ! str_starts_with($path, '/') || str_starts_with($path, '//') || strlen($path) > 500) {
            return null;
        }

        return preg_replace('/[^A-Za-z0-9\-._~\/%]/', '', $path) ?: null;
    }
}
