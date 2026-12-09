<?php

namespace App\Providers;

use App\Blocks\BlockRegistry;
use App\Blocks\Types\HeroBlock;
use App\Blocks\Types\ImageBlock;
use App\Blocks\Types\RichTextBlock;
use App\Blocks\Types\SectionBlock;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Support\ImpersonationSession;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Throwable;

/**
 * Class AppServiceProvider.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BlockRegistry::class, function ($app) {
            $registry = new BlockRegistry;

            foreach ([HeroBlock::class, RichTextBlock::class, ImageBlock::class, SectionBlock::class] as $type) {
                $registry->register($app->make($type));
            }

            return $registry;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Stable type names for polymorphic columns (content versions, audit log).
        Relation::morphMap([
            Page::contentType() => Page::class,
            Post::contentType() => Post::class,
        ]);

        // Guard Setting access until table exists
        if (! $this->settingsTableExists()) {
            return;
        }

        // Flags
        Inertia::share([
            'twoFactorEnabled' => fn () => Setting::getBooleanValue('features.enable_two_factor_auth', false),
            'maintenanceModeEnabled' => fn () => Setting::getBooleanValue('features.maintenance_mode', false),
            'isImpersonating' => fn () => ImpersonationSession::isImpersonating(),
            'impersonator' => fn () => ImpersonationSession::impersonator()?->only(['id', 'name', 'email']),
        ]);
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
