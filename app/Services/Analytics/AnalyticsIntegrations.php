<?php

namespace App\Services\Analytics;

use App\Models\Page;
use App\Models\Setting;
use App\Services\Website\Homepage;

/**
 * Third-party analytics the website can load: a fixed list of providers,
 * each configured with validated identifiers only. There is no field for
 * pasting script code; the public layout builds each provider's script
 * itself from these values.
 *
 * With consent required (the default), nothing is loaded until a visitor
 * accepts analytics in the consent banner. This helps with privacy rules
 * but does not by itself make a site compliant.
 */
class AnalyticsIntegrations
{
    public const PROVIDER = 'analytics.provider';

    public const CONSENT_REQUIRED = 'privacy.consent_required';

    public const POLICY_PAGE = 'privacy.policy_page_id';

    public const COOKIE_PAGE = 'privacy.cookie_page_id';

    public const BANNER_TEXT = 'privacy.banner_text';

    public const PROVIDERS = [
        'none' => 'None',
        'google' => 'Google Analytics 4',
        'plausible' => 'Plausible',
        'umami' => 'Umami',
        'matomo' => 'Matomo',
    ];

    /** Patterns for each identifier; the same checks run when saving and before sharing. */
    public const PATTERNS = [
        'analytics.google.measurement_id' => '/^G-[A-Z0-9]{4,16}$/',
        'analytics.plausible.domain' => '/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
        'analytics.plausible.host' => '/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
        'analytics.umami.website_id' => '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
        'analytics.umami.host' => '/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
        'analytics.matomo.url' => '#^https://([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}(/[A-Za-z0-9._~-]+)*/$#',
        'analytics.matomo.site_id' => '/^[1-9][0-9]{0,8}$/',
    ];

    /** Fields each provider needs, and defaults for the optional ones. */
    private const FIELDS = [
        'google' => ['measurement_id' => null],
        'plausible' => ['domain' => null, 'host' => 'plausible.io'],
        'umami' => ['website_id' => null, 'host' => 'cloud.umami.is'],
        'matomo' => ['url' => null, 'site_id' => null],
    ];

    public static function valid(string $key, mixed $value): bool
    {
        return is_string($value) && isset(self::PATTERNS[$key]) && preg_match(self::PATTERNS[$key], $value) === 1;
    }

    /**
     * What the public layout needs: the provider and its checked settings,
     * whether to ask for consent first, and the policy page links. Null
     * when no provider is set up or a setting fails its check.
     *
     * @return array{provider: string, settings: array<string, string>, consent_required: bool, banner_text: string|null, policy_url: string|null, cookie_url: string|null}|null
     */
    public function forWebsite(): ?array
    {
        $provider = (string) Setting::getValue(self::PROVIDER, 'none');

        if (! isset(self::FIELDS[$provider])) {
            return null;
        }

        $settings = [];

        foreach (self::FIELDS[$provider] as $field => $default) {
            $key = "analytics.{$provider}.{$field}";
            $value = Setting::getValue($key);
            $value = blank($value) ? $default : strtolower(trim((string) $value));

            if ($field === 'measurement_id' && is_string($value)) {
                $value = strtoupper($value);
            }

            if ($field === 'url' && is_string($value)) {
                $value = rtrim($value, '/').'/';
            }

            if (! self::valid($key, $value)) {
                return null;
            }

            $settings[$field] = $value;
        }

        $text = trim((string) Setting::getValue(self::BANNER_TEXT, ''));

        return [
            'provider' => $provider,
            'settings' => $settings,
            'consent_required' => Setting::getBooleanValue(self::CONSENT_REQUIRED, true),
            'banner_text' => $text === '' ? null : mb_substr($text, 0, 300),
            'policy_url' => $this->pageUrl(Setting::getValue(self::POLICY_PAGE)),
            'cookie_url' => $this->pageUrl(Setting::getValue(self::COOKIE_PAGE)),
        ];
    }

    private function pageUrl(mixed $id): ?string
    {
        if (! is_numeric($id)) {
            return null;
        }

        $page = Page::query()->listed()->with('publishedVersion')->find((int) $id);

        if ($page === null) {
            return null;
        }

        return app(Homepage::class)->isHomepage($page) ? '/' : '/'.$page->published_slug;
    }
}
