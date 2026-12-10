<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\LoadBillingConfig;
use App\Services\LoadEmailConfig;
use App\Services\LoadOAuthConfig;
use App\Services\Media\MediaStorage;
use App\Support\SiteLanguages;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Class SettingsServiceProvider.
 */
class SettingsServiceProvider extends ServiceProvider
{
    use LoadBillingConfig, LoadEmailConfig, LoadOAuthConfig;

    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap settings and share them with the application.
     */
    public function boot(): void
    {

        // Defer logic until app is fully booted
        $this->app->booted(function () {
            // Only proceed if the 'settings' table exists
            if (! $this->settingsTableExists()) {
                return;
            }

            // Set the application locale from settings. Only a known language
            // is used: anything else (a hand-edited or imported value) falls
            // back to English rather than failing every request.
            $language = Setting::getValue('site.language', SiteLanguages::FALLBACK);
            App::setLocale(SiteLanguages::supports($language) ? $language : SiteLanguages::FALLBACK);

            $this->loadBillingConfig();
            $this->loadOAuthConfig();
            $this->loadEmailConfig();

            // Media uploads go to the bucket set up in Site Settings > Storage.
            app(MediaStorage::class)->apply();
        });
    }

    private function settingsTableExists(): bool
    {
        try {
            return Schema::hasTable('settings');
        } catch (Throwable) {
            return false;
        }
    }
}
