<?php

use App\Models\CustomerSubscription;
use App\Models\User;
use App\Support\Features;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

describe('member accounts switched off', function () {
    beforeEach(fn () => setSetting(Features::MEMBER_ACCOUNTS, 'false'));

    test('the member area does not exist for members', function () {
        $this->actingAs(User::factory()->create());

        $this->get('/dashboard')->assertNotFound();
        $this->get(route('settings.profile.edit'))->assertNotFound();
        $this->get(route('subscriptions.index'))->assertNotFound();
    });

    test('staff are sent to the admin panel', function () {
        $this->actingAs(cmsUser('editor'))->get('/dashboard')->assertRedirect('/admin');
    });

    test('members cannot sign in but staff can', function () {
        $member = User::factory()->create(['password' => Hash::make('password')]);

        $this->post('/login', ['login' => $member->email, 'password' => 'password'])
            ->assertSessionHasErrors();
        $this->assertGuest();

        $editor = cmsUser('editor');
        $editor->forceFill(['password' => Hash::make('password')])->save();

        $this->post('/login', ['login' => $editor->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($editor);
    });

    test('registration and billing are switched off with it', function () {
        setSetting(Features::REGISTRATION, 'true');

        expect(Features::enabled(Features::REGISTRATION))->toBeFalse()
            ->and(Features::billing())->toBeFalse();
    });
});

test('the member dashboard shows the current subscription', function () {
    $member = User::factory()->create(['email_verified_at' => now()]);
    $subscription = CustomerSubscription::factory()->create([
        'user_id' => $member->id,
        'status' => 'active',
        'ended_at' => null,
        'current_subscription_key' => 'user:'.$member->id,
        'metadata' => ['provider' => 'paystack', 'currency' => 'NGN'],
    ]);

    $this->actingAs($member)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('subscription.id', $subscription->id)
            ->where('subscription.provider', 'paystack')
            ->where('subscription.can_cancel', true));
});

test('the member dashboard has no subscription for a new member', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('subscription', null));
});
