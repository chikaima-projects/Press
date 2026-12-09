<?php

use App\Filament\Resources\FormResource;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Page;
use App\Notifications\NewFormSubmission;
use App\Services\Forms\Captcha;
use App\Services\Forms\FormFields;
use App\Services\Forms\FormSubmitter;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 */
function contactForm(array $overrides = []): Form
{
    return Form::query()->create([
        'name' => 'Contact us',
        'kind' => 'contact',
        'fields' => [
            ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true, 'placeholder' => null, 'help' => null, 'options' => []],
            ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true, 'placeholder' => null, 'help' => null, 'options' => []],
            ['key' => 'topic', 'type' => 'select', 'label' => 'Topic', 'required' => false, 'placeholder' => null, 'help' => null, 'options' => ['Sales', 'Support']],
            ['key' => 'message', 'type' => 'textarea', 'label' => 'Message', 'required' => true, 'placeholder' => null, 'help' => null, 'options' => []],
            ['key' => 'consent', 'type' => 'consent', 'label' => 'You may contact me.', 'required' => true, 'placeholder' => null, 'help' => null, 'options' => []],
        ],
        'notify_emails' => ['team@example.com'],
        ...$overrides,
    ]);
}

/**
 * @param  array<string, mixed>  $fields
 * @param  array<string, mixed>  $extra
 */
function sendForm(Form $form, array $fields = [], array $extra = []): TestResponse
{
    return test()->from('/contact')->post('/forms/'.$form->id, [
        'fields' => [...['name' => 'Ada', 'email' => 'ada@example.com', 'topic' => 'Sales', 'message' => 'Hello there', 'consent' => true], ...$fields],
        'token' => Crypt::encryptString((string) (time() - 10)),
        'page' => '/contact',
        ...$extra,
    ]);
}

beforeEach(function () {
    Notification::fake();
});

test('a form on a page shows its fields and a spam-check token', function () {
    $form = contactForm();
    publishContent(Page::class, pageInput(['slug' => 'contact', 'blocks' => [['type' => 'form', 'data' => ['form_id' => $form->id, 'heading' => 'Write to us']]]]));

    $this->get('/contact')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('page.blocks.0.type', 'form')
        ->where('page.blocks.0.data.heading', 'Write to us')
        ->where('page.blocks.0.data.form.action', '/forms/'.$form->id)
        ->has('page.blocks.0.data.form.fields', 5)
        ->where('page.blocks.0.data.form.fields.2.options', ['Sales', 'Support'])
        ->where('page.blocks.0.data.form.token', fn (string $token) => $token !== '')
        ->missing('page.blocks.0.data.form.notify_emails'));

    $form->update(['is_enabled' => false]);

    $this->get('/contact')->assertInertia(fn (Assert $page) => $page->has('page.blocks', 0));
});

test('a valid submission is stored with a snapshot of the fields and emailed', function () {
    $form = contactForm();

    sendForm($form)->assertRedirect('/contact')->assertSessionHas('form_submitted', ['form' => $form->id, 'message' => 'Thank you. Your message has been sent.']);

    $submission = FormSubmission::query()->sole();

    expect($submission->form_name)->toBe('Contact us')
        ->and($submission->form_version)->toBe(1)
        ->and($submission->data)->toBe(['name' => 'Ada', 'email' => 'ada@example.com', 'topic' => 'Sales', 'message' => 'Hello there', 'consent' => true])
        ->and(array_column($submission->fields, 'label'))->toBe(['Name', 'Email', 'Topic', 'Message', 'You may contact me.'])
        ->and($submission->consented_at)->not->toBeNull()
        ->and($submission->consent_text)->toBe('You may contact me.')
        ->and($submission->page_url)->toBe('/contact')
        ->and($submission->status)->toBe('new');

    Notification::assertSentOnDemand(NewFormSubmission::class, fn ($notification, $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === ['team@example.com']);
});

test('answers are checked on the server', function () {
    $form = contactForm();

    sendForm($form, ['name' => '', 'email' => 'not-an-email', 'topic' => 'Bribes', 'message' => str_repeat('a', 5001), 'consent' => false])
        ->assertSessionHasErrors(['fields.name', 'fields.email', 'fields.topic', 'fields.message', 'fields.consent']);

    expect(FormSubmission::query()->count())->toBe(0);
});

test('extra answers are not stored', function () {
    sendForm($form = contactForm(), ['is_admin' => true]);

    expect(FormSubmission::query()->sole()->data)->not->toHaveKey('is_admin');
});

test('spam is quietly dropped: honeypot, too fast, or no token', function (string $case) {
    $extra = match ($case) {
        'honeypot' => [FormSubmitter::HONEYPOT => 'http://spam.test'],
        'instant' => ['token' => Crypt::encryptString((string) time())],
        default => ['token' => 'abc'],
    };

    sendForm(contactForm(), [], $extra)->assertSessionHas('form_submitted');

    expect(FormSubmission::query()->count())->toBe(0);
    Notification::assertNothingSent();
})->with(['honeypot', 'instant', 'forged']);

test('the same answers sent twice are stored once', function () {
    $form = contactForm();

    sendForm($form);
    sendForm($form);

    expect(FormSubmission::query()->count())->toBe(1);
    Notification::assertSentOnDemandTimes(NewFormSubmission::class, 1);
});

test('a turned-off or unknown form is not found', function () {
    sendForm(contactForm(['is_enabled' => false]))->assertNotFound();
    $this->post('/forms/999', [])->assertNotFound();
});

test('submissions are rate limited per visitor', function () {
    $form = contactForm();

    foreach (range(1, 5) as $i) {
        sendForm($form, ['message' => "Message {$i}"])->assertRedirect();
    }

    sendForm($form, ['message' => 'One too many'])->assertStatus(429);
});

test('a failed email keeps the submission and records the failure', function () {
    Notification::swap(new class
    {
        public function send(...$args): never
        {
            throw new RuntimeException('Mail server unavailable');
        }
    });

    sendForm(contactForm())->assertSessionHas('form_submitted');

    $submission = FormSubmission::query()->sole();
    expect($submission->notification_status)->toBe('failed')
        ->and($submission->notification_error)->toBe('Mail server unavailable');
});

test('a queued email that finally fails is recorded on the submission', function () {
    sendForm(contactForm());
    $submission = FormSubmission::query()->sole();

    (new NewFormSubmission($submission))->failed(new RuntimeException('Timed out'));

    expect($submission->fresh()->notification_status)->toBe('failed');
});

test('a sent email is recorded on the submission', function () {
    Notification::swap(new ChannelManager(app()));

    sendForm(contactForm());

    expect(FormSubmission::query()->sole()->notification_status)->toBe('sent');
});

test('the email escapes what visitors wrote and replies to them', function () {
    sendForm(contactForm(), ['name' => '<script>alert(1)</script>']);

    $mail = (new NewFormSubmission(FormSubmission::query()->sole()))->toMail(new AnonymousNotifiable);
    $html = (string) $mail->render();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;')
        ->and($mail->replyTo[0][0])->toBe('ada@example.com');
});

test('forms with the CAPTCHA turned on check it with Cloudflare', function () {
    setSetting(Captcha::SITE_KEY, 'site-key');
    setSetting(Captcha::SECRET_KEY, 'secret-key');
    $form = contactForm(['use_captcha' => true]);

    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);

    sendForm($form, [], ['captcha' => 'bad'])->assertSessionHasErrors('captcha');
    sendForm($form, [], ['captcha' => 'good'])->assertSessionHasNoErrors();

    expect(FormSubmission::query()->count())->toBe(1);
    Http::assertSent(fn ($request) => $request['secret'] === 'secret-key' && ! isset($request['remoteip']));
});

test('changing the fields makes a new form version; submissions keep theirs', function () {
    $form = contactForm();
    sendForm($form);

    $fields = $form->fields;
    $fields[0]['label'] = 'Full name';
    $form->update(['fields' => $fields]);
    $form->update(['name' => 'Get in touch']);

    expect($form->fresh()->version)->toBe(2)
        ->and(FormSubmission::query()->sole()->fields[0]['label'])->toBe('Name');
});

test('old submissions are deleted after the form keeps them', function () {
    $form = contactForm(['retention_days' => 30]);
    sendForm($form);
    $this->travel(31)->days();
    sendForm($form, ['message' => 'Recent']);

    $this->artisan('forms:prune-submissions')->assertSuccessful();

    expect(FormSubmission::query()->pluck('data')->pluck('message')->all())->toBe(['Recent']);
});

test('newsletter forms need an email field', function () {
    expect(fn () => FormFields::validate([
        ['key' => 'name', 'type' => 'text', 'label' => 'Name'],
    ], 'newsletter'))->toThrow(ValidationException::class);

    expect(fn () => FormFields::validate([
        ['key' => 'pick', 'type' => 'select', 'label' => 'Pick', 'options' => []],
    ], 'contact'))->toThrow(ValidationException::class);

    expect(FormFields::validate(FormResource::template('newsletter'), 'newsletter'))->toHaveCount(3);
});
