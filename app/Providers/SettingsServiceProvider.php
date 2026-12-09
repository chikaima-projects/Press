<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\LoadBillingConfig;
use App\Services\LoadEmailConfig;
use App\Services\LoadOAuthConfig;
use App\Services\Media\MediaStorage;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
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

            // Set application locale from settings (default 'en')
            $language = Setting::getValue('site.language', 'en');
            if (! empty($language)) {
                App::setLocale($language);
            }

            // Share core site settings with Inertia views
            Inertia::share('site', [
                'name' => Setting::getValue('site.name', 'Press by C'),
                'url' => Setting::getValue('site.url', 'https://press.chikaima.com'),
                'description' => Setting::getValue('site.description', ''),
                'logo' => Setting::getValue('site.logo', '/logos/logo.png'),
                'favicon' => Setting::getValue('site.favicon', '/favicon.ico'),
                'timezone' => Setting::getValue('site.timezone', 'UTC'),
                'language' => $language,
            ]);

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
