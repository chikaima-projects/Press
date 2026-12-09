<?php

use App\Events\Newsletter\NewsletterSubscribed;
use App\Events\Newsletter\NewsletterUnsubscribed;
use App\Filament\Resources\FormResource;
use App\Filament\Resources\NewsletterSubscriberResource\Pages\ManageSubscribers;
use App\Models\Form;
use App\Models\NewsletterSubscriber;
use App\Notifications\ConfirmNewsletterSubscription;
use App\Services\Forms\FormFields;
use App\Services\Newsletter\NewsletterSubscriptions;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();

    $fields = FormFields::validate(FormResource::template('newsletter'), 'newsletter');
    $this->form = Form::query()->create(['name' => 'Newsletter', 'kind' => 'newsletter', 'fields' => $fields]);
    $this->keys = array_column($fields, 'key');
});

function signUp(string $email = 'Ada@Example.com', string $name = 'Ada'): TestResponse
{
    [$emailKey, $nameKey, $consentKey] = test()->keys;

    return test()->from('/')->post('/forms/'.test()->form->id, [
        'fields' => [$emailKey => $email, $nameKey => $name, $consentKey => true],
        'token' => Crypt::encryptString((string) (time() - 10)),
    ]);
}

test('signing up asks for confirmation before counting as subscribed', function () {
    Event::fake([NewsletterSubscribed::class]);

    signUp()->assertSessionHas('form_submitted.message', 'Almost done: check your inbox to confirm your subscription.');

    $subscriber = NewsletterSubscriber::query()->sole();

    expect($subscriber->email)->toBe('ada@example.com')
        ->and($subscriber->name)->toBe('Ada')
        ->and($subscriber->status)->toBe(NewsletterSubscriber::PENDING)
        ->and($subscriber->consent_text)->toBe('I agree to receive emails. I can unsubscribe at any time.')
        ->and($subscriber->consented_at)->not->toBeNull();

    Notification::assertSentOnDemand(ConfirmNewsletterSubscription::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === 'ada@example.com');
    Event::assertNotDispatched(NewsletterSubscribed::class);

    $this->get($subscriber->confirmUrl())->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('website/newsletter')
        ->where('title', 'You are subscribed'));

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriber::SUBSCRIBED)
        ->and($subscriber->fresh()->confirmed_at)->not->toBeNull();
    Event::assertDispatched(NewsletterSubscribed::class);
});

test('confirmation links must be signed and expire', function () {
    signUp();
    $subscriber = NewsletterSubscriber::query()->sole();

    $this->get('/newsletter/confirm/'.$subscriber->id)->assertForbidden();

    $link = $subscriber->confirmUrl();
    $this->travel(NewsletterSubscriber::CONFIRM_DAYS + 1)->days();
    $this->get($link)->assertForbidden();

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriber::PENDING);
});

test('without double opt-in a sign-up is subscribed straight away', function () {
    setSetting(NewsletterSubscriptions::DOUBLE_OPT_IN, 'false');
    Event::fake([NewsletterSubscribed::class]);

    signUp()->assertSessionHas('form_submitted.message', 'Thank you. You are subscribed.');

    expect(NewsletterSubscriber::query()->sole()->status)->toBe(NewsletterSubscriber::SUBSCRIBED);
    Notification::assertSentOnDemandTimes(ConfirmNewsletterSubscription::class, 0);
    Event::assertDispatched(NewsletterSubscribed::class);
});

test('signing up twice keeps one record and sends one confirmation', function () {
    signUp();
    signUp('ada@example.com', 'Ada Lovelace');

    expect(NewsletterSubscriber::query()->count())->toBe(1)
        ->and(NewsletterSubscriber::query()->sole()->name)->toBe('Ada Lovelace');
    Notification::assertSentOnDemandTimes(ConfirmNewsletterSubscription::class, 1);
});

test('a confirmed subscriber signing up again changes nothing', function () {
    signUp();
    $subscriber = NewsletterSubscriber::query()->sole();
    app(NewsletterSubscriptions::class)->confirm($subscriber);
    $this->travel(1)->hour();

    signUp('ada@example.com', 'Someone else');

    expect($subscriber->fresh()->name)->toBe('Ada')->and($subscriber->fresh()->status)->toBe(NewsletterSubscriber::SUBSCRIBED);
    Notification::assertSentOnDemandTimes(ConfirmNewsletterSubscription::class, 1);
});

test('unsubscribing takes a click on the signed page', function () {
    Event::fake([NewsletterUnsubscribed::class]);
    signUp();
    $subscriber = NewsletterSubscriber::query()->sole();
    app(NewsletterSubscriptions::class)->confirm($subscriber);

    $url = $subscriber->unsubscribeUrl();

    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('title', 'Unsubscribe')
        ->where('unsubscribe_url', $url));
    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriber::SUBSCRIBED);

    $this->post($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('title', 'You are unsubscribed'));

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriber::UNSUBSCRIBED);
    Event::assertDispatched(NewsletterUnsubscribed::class);

    $this->post('/newsletter/unsubscribe/'.$subscriber->id)->assertForbidden();
});

test('someone who unsubscribed can sign up again', function () {
    signUp();
    $subscriber = NewsletterSubscriber::query()->sole();
    app(NewsletterSubscriptions::class)->unsubscribe($subscriber);
    $this->travel(1)->hour();

    signUp();

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriber::PENDING)
        ->and($subscriber->fresh()->unsubscribed_at)->toBeNull();
    Notification::assertSentOnDemandTimes(ConfirmNewsletterSubscription::class, 2);
});

test('contact forms do not sign anyone up', function () {
    $this->form->update(['kind' => 'contact']);

    signUp();

    expect(NewsletterSubscriber::query()->count())->toBe(0);
});

test('newsletter forms need a consent checkbox', function () {
    expect(fn () => FormFields::validate([['key' => 'email', 'type' => 'email', 'label' => 'Email']], 'newsletter'))
        ->toThrow(ValidationException::class);
});

test('administrators see, unsubscribe and export subscribers', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(cmsUser('administrator'));
    signUp();
    $subscriber = NewsletterSubscriber::query()->sole();
    app(NewsletterSubscriptions::class)->confirm($subscriber);

    Livewire::test(ManageSubscribers::class)
        ->assertCanSeeTableRecords([$subscriber])
        ->callAction(TestAction::make('unsubscribe')->table($subscriber))
        ->assertCanNotSeeTableRecords([$subscriber]);

    expect($subscriber->fresh()->status)->toBe(NewsletterSubscriber::UNSUBSCRIBED);

    Livewire::test(ManageSubscribers::class)->set('activeTab', 'all')
        ->callAction('export')
        ->assertFileDownloaded('newsletter-subscribers-'.now()->format('Y-m-d').'.csv');

    $this->actingAs(cmsUser('editor'))->get('/admin/newsletter-subscribers')->assertForbidden();
});
