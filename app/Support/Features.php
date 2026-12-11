<?php

namespace App\Support;

use App\Extensions\Entitlements;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;

/**
 * Central source of truth for optional modules.
 *
 * Each module is controlled by a boolean setting in the "features" group, so
 * administrators can switch it on or off from the Site Settings page without
 * a deployment. Modules that depend on external credentials (social login,
 * billing) are additionally unavailable until those credentials exist.
 */
final class Features
{
    public const REGISTRATION = 'features.enable_registration';

    public const SOCIAL_LOGIN = 'features.social_login';

    public const MAGIC_LINK = 'features.magic_link';

    public const BILLING = 'features.billing';

    public const BLOG = 'features.blog';

    public const NEWSLETTER = 'features.newsletter';

    public const CONTACT_FORMS = 'features.contact_forms';

    /** Comments on blog posts (each post can also turn them off). */
    public const COMMENTS = 'features.comments';

    public const PUBLIC_SEARCH = 'features.public_search';

    public const DARK_MODE = 'features.dark_mode';

    public const ANALYTICS = 'features.analytics';

    /** Visitors may sign in to the member area (subscriptions, profile). */
    public const MEMBER_ACCOUNTS = 'features.member_accounts';

    /**
     * Social login providers supported by the application.
     */
    public const SOCIAL_PROVIDERS = ['google', 'github'];

    /**
     * Defaults applied when a feature has no stored setting yet. Modules that
     * existed before this class keep their previous behaviour (enabled).
     *
     * @var array<string, bool>
     */
    private const DEFAULTS = [
        self::REGISTRATION => false,
        self::SOCIAL_LOGIN => true,
        self::MAGIC_LINK => true,
        self::BILLING => true,
        self::BLOG => true,
        self::NEWSLETTER => false,
        self::CONTACT_FORMS => true,
        self::COMMENTS => true,
        self::PUBLIC_SEARCH => true,
        self::DARK_MODE => true,
        self::ANALYTICS => true,
        self::MEMBER_ACCOUNTS => true,
    ];

    /**
     * Module name => setting key, used by the feature middleware.
     *
     * @var array<string, string>
     */
    private const MODULES = [
        'registration' => self::REGISTRATION,
        'social_login' => self::SOCIAL_LOGIN,
        'magic_link' => self::MAGIC_LINK,
        'billing' => self::BILLING,
        'blog' => self::BLOG,
        'newsletter' => self::NEWSLETTER,
        'contact_forms' => self::CONTACT_FORMS,
        'comments' => self::COMMENTS,
        'public_search' => self::PUBLIC_SEARCH,
        'dark_mode' => self::DARK_MODE,
        'analytics' => self::ANALYTICS,
        'member_accounts' => self::MEMBER_ACCOUNTS,
    ];

    /**
     * Default value per setting key, used when nothing is stored yet.
     *
     * @return array<string, bool>
     */
    public static function defaults(): array
    {
        return self::DEFAULTS;
    }

    /**
     * Whether the given setting-backed feature is switched on (and, for a
     * module, included in the plan).
     */
    public static function enabled(string $key): bool
    {
        if (! self::entitledSetting($key)) {
            return false;
        }

        // Without member accounts nobody outside the staff can sign up.
        if ($key === self::REGISTRATION && ! self::enabled(self::MEMBER_ACCOUNTS)) {
            return false;
        }

        return Setting::getBooleanValue($key, self::DEFAULTS[$key] ?? false);
    }

    /**
     * Whether the plan includes a feature, by module short name (see
     * modules()) or a package's own feature name. Always true in the
     * open-source edition.
     */
    public static function entitled(string $feature): bool
    {
        return app(Entitlements::class)->allows($feature);
    }

    /**
     * Whether the plan includes the module behind a "features.*" setting key.
     * Settings that are not modules are always included.
     */
    public static function entitledSetting(string $key): bool
    {
        $module = array_search($key, self::MODULES, true);

        return $module === false || self::entitled($module);
    }

    /**
     * Whether visitors may have accounts and use the member area. When off,
     * only staff (users who can open the admin panel) can sign in.
     */
    public static function memberAccounts(): bool
    {
        return self::enabled(self::MEMBER_ACCOUNTS);
    }

    public static function canSignIn(User $user): bool
    {
        return self::memberAccounts() || $user->canAccessPanel(Filament::getPanel('admin'));
    }

    /**
     * Whether a module (by short name, e.g. "billing") is available.
     */
    public static function module(string $module): bool
    {
        return match ($module) {
            'billing' => self::billing(),
            'social_login' => self::socialProviders() !== [],
            default => isset(self::MODULES[$module]) && self::enabled(self::MODULES[$module]),
        };
    }

    /**
     * @return list<string>
     */
    public static function modules(): array
    {
        return array_keys(self::MODULES);
    }

    /**
     * Customer-facing billing requires the install-level switch
     * (BILLING_ENABLED, on unless turned off), the administrator toggle and
     * member accounts (subscriptions belong to members).
     */
    public static function billing(): bool
    {
        return (bool) config('billing.enabled') && self::enabled(self::BILLING) && self::memberAccounts();
    }

    /**
     * Providers that are switched on and have credentials stored.
     *
     * @return list<string>
     */
    public static function socialProviders(): array
    {
        if (! self::enabled(self::SOCIAL_LOGIN)) {
            return [];
        }

        return array_values(array_filter(
            self::SOCIAL_PROVIDERS,
            fn (string $provider): bool => self::socialProviderConfigured($provider),
        ));
    }

    public static function socialProviderAvailable(string $provider): bool
    {
        return in_array($provider, self::socialProviders(), true);
    }

    private static function socialProviderConfigured(string $provider): bool
    {
        return filled(Setting::getValue("social.{$provider}.client_id"))
            && filled(Setting::getValue("social.{$provider}.client_secret"));
    }

    /**
     * Feature flags that are safe to expose to the browser.
     *
     * @return array<string, bool|list<string>>
     */
    public static function forFrontend(): array
    {
        return [
            'registration' => self::enabled(self::REGISTRATION),
            'magic_link' => self::enabled(self::MAGIC_LINK),
            'social_providers' => self::socialProviders(),
            'billing' => self::billing(),
            'blog' => self::enabled(self::BLOG),
            'newsletter' => self::enabled(self::NEWSLETTER),
            'contact_forms' => self::enabled(self::CONTACT_FORMS),
            'comments' => self::enabled(self::BLOG) && self::enabled(self::COMMENTS),
            'public_search' => self::enabled(self::PUBLIC_SEARCH),
            'dark_mode' => self::enabled(self::DARK_MODE),
            'member_accounts' => self::memberAccounts(),
        ];
    }
}
