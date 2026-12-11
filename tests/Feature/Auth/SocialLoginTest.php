<?php

namespace Tests\Feature\Auth;

use App\Models\Setting;
use App\Models\User;
use App\Support\Features;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

/**
 * Class SocialLoginTest.
 */
class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (Features::SOCIAL_PROVIDERS as $provider) {
            $this->configureProvider($provider);
        }

        // Signing in with a new social account creates an account.
        Setting::updateOrCreate(
            ['key' => Features::REGISTRATION],
            ['value' => 'true', 'type' => 'boolean', 'group' => 'features']
        );
    }

    public function test_social_login_is_unavailable_when_switched_off(): void
    {
        Setting::updateOrCreate(
            ['key' => Features::SOCIAL_LOGIN],
            ['value' => 'false', 'type' => 'boolean', 'group' => 'features']
        );

        Socialite::shouldReceive('driver')->never();

        $this->get('/login/google')->assertNotFound();
        $this->get('/auth/github/callback')->assertNotFound();
        $this->get('/login')->assertInertia(fn ($page) => $page->where('features.social_providers', []));
    }

    public function test_provider_without_credentials_is_unavailable(): void
    {
        Setting::where('key', 'social.github.client_secret')->first()->update(['value' => '']);

        Socialite::shouldReceive('driver')->never();

        $this->get('/login/github')->assertNotFound();
        $this->get('/login')->assertInertia(fn ($page) => $page->where('features.social_providers', ['google']));
    }

    public function test_removed_providers_have_no_routes(): void
    {
        foreach (['microsoft', 'yahoo', 'twitter'] as $provider) {
            $this->get("/login/{$provider}")->assertNotFound();
            $this->get("/auth/{$provider}/callback")->assertNotFound();
        }
    }

    public function test_verified_google_user_can_sign_in_and_create_an_account(): void
    {
        Setting::updateOrCreate(
            ['key' => 'features.enable_two_factor_auth'],
            ['value' => false, 'type' => 'boolean', 'group' => 'features']
        );

        $providerUser = $this->fakeProviderUser(
            id: 'google-user-1',
            email: 'social@example.com',
            name: 'Social User',
            raw: ['verified_email' => true],
        );

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($providerUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'social@example.com',
            'oauth_provider' => 'google',
            'oauth_provider_id' => 'google-user-1',
        ]);
    }

    public function test_new_social_accounts_are_refused_while_registration_is_closed(): void
    {
        Setting::updateOrCreate(['key' => Features::REGISTRATION], ['value' => 'false', 'type' => 'boolean', 'group' => 'features']);

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($this->fakeProviderUser(
            id: 'google-user-2', email: 'new@example.com', name: 'New', raw: ['verified_email' => true],
        ));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_new_social_accounts_join_the_waiting_list_when_approval_is_on(): void
    {
        Setting::updateOrCreate(['key' => Features::REGISTRATION_APPROVAL], ['value' => 'true', 'type' => 'boolean', 'group' => 'features']);

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($this->fakeProviderUser(
            id: 'google-user-3', email: 'later@example.com', name: 'Later', raw: ['verified_email' => true],
        ));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertGuest();
        $this->assertTrue(User::query()->where('email', 'later@example.com')->firstOrFail()->isWaitlisted());
    }

    public function test_social_login_redirect_routes_do_not_require_two_factor_authentication_to_be_enabled(): void
    {
        Setting::updateOrCreate(
            ['key' => 'features.enable_two_factor_auth'],
            ['value' => false, 'type' => 'boolean', 'group' => 'features']
        );

        $driver = Mockery::mock();
        $driver->shouldReceive('redirect')->once()->andReturn(redirect('https://accounts.example.test/oauth'));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

        $this->get('/login/google')->assertRedirect('https://accounts.example.test/oauth');
    }

    public function test_existing_local_account_is_not_auto_linked_by_social_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'email_verified_at' => now(),
        ]);

        $providerUser = $this->fakeProviderUser(
            id: 'google-user-2',
            email: 'existing@example.com',
            name: 'Existing User',
            raw: ['verified_email' => true],
        );

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($providerUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'oauth_provider' => 'google',
            'oauth_provider_id' => 'google-user-2',
        ]);
    }

    public function test_github_user_with_verified_primary_email_can_sign_in(): void
    {
        $providerUser = $this->fakeProviderUser(
            id: 'github-user-1',
            email: 'maintainer@example.com',
            name: 'Repo Maintainer',
            raw: ['login' => 'maintainer'],
        );

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($providerUser);
        Socialite::shouldReceive('driver')->with('github')->once()->andReturn($driver);

        $response = $this->get('/auth/github/callback');

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'maintainer@example.com',
            'oauth_provider' => 'github',
            'oauth_provider_id' => 'github-user-1',
        ]);
    }

    /**
     * Some providers serialize booleans as strings (e.g. "true"/"1") rather than
     * native booleans in their raw user payload. providerEmailIsVerified() runs
     * every flag through filter_var(..., FILTER_VALIDATE_BOOLEAN), so these
     * truthy string forms must still be accepted as verified.
     */
    public function test_truthy_string_verified_flags_are_accepted_across_providers(): void
    {
        $cases = [
            ['provider' => 'google', 'raw' => ['verified_email' => 'true']],
            ['provider' => 'google', 'raw' => ['email_verified' => '1']],
            ['provider' => 'google', 'raw' => ['verified_email' => 'yes']],
        ];

        foreach ($cases as $i => $case) {
            $email = "string-verified-{$case['provider']}-{$i}@example.com";

            $providerUser = $this->fakeProviderUser(
                id: "{$case['provider']}-string-user-{$i}",
                email: $email,
                name: 'String Verified User',
                raw: $case['raw'],
            );

            $driver = Mockery::mock();
            $driver->shouldReceive('user')->once()->andReturn($providerUser);
            Socialite::shouldReceive('driver')->with($case['provider'])->once()->andReturn($driver);

            $response = $this->get("/auth/{$case['provider']}/callback");

            $response->assertRedirect('/dashboard');
            $this->assertDatabaseHas('users', [
                'email' => $email,
                'oauth_provider' => $case['provider'],
            ]);

            $this->post('/logout');
        }
    }

    /**
     * A falsy-but-non-empty string ("0"/"false") must not be misread as
     * verified by filter_var's loose coercion.
     */
    public function test_falsy_string_verified_flags_are_rejected(): void
    {
        $providerUser = $this->fakeProviderUser(
            id: 'google-falsy-string-user',
            email: 'falsy-string@example.com',
            name: 'Falsy String User',
            raw: ['verified_email' => 'false'],
        );

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($providerUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'falsy-string@example.com',
        ]);
    }

    private function configureProvider(string $provider): void
    {
        foreach (['client_id' => "{$provider}-client-id", 'client_secret' => "{$provider}-client-secret"] as $field => $value) {
            Setting::updateOrCreate(
                ['key' => "social.{$provider}.{$field}"],
                ['value' => $value, 'type' => 'string', 'group' => 'social']
            );
        }
    }

    private function fakeProviderUser(string $id, ?string $email, ?string $name, array $raw = [], ?string $nickname = null): AbstractUser
    {
        return new class($id, $email, $name, $raw, $nickname) extends AbstractUser
        {
            public function __construct(
                private string $providerId,
                ?string $email,
                ?string $name,
                array $raw,
                ?string $nickname
            ) {
                $this->email = $email;
                $this->name = $name;
                $this->nickname = $nickname;
                $this->user = $raw;
            }

            public function getId()
            {
                return $this->providerId;
            }
        };
    }
}
