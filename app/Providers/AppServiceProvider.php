<?php

namespace App\Providers;

use App\Blocks\BlockRegistry;
use App\Blocks\BlockType;
use App\Blocks\Types\CallToActionBlock;
use App\Blocks\Types\FaqBlock;
use App\Blocks\Types\FeatureGridBlock;
use App\Blocks\Types\FilesBlock;
use App\Blocks\Types\GalleryBlock;
use App\Blocks\Types\HeroBlock;
use App\Blocks\Types\ImageBlock;
use App\Blocks\Types\ImageTextBlock;
use App\Blocks\Types\RichTextBlock;
use App\Blocks\Types\SectionBlock;
use App\Blocks\Types\SpacerBlock;
use App\Blocks\Types\TestimonialsBlock;
use App\Blocks\Types\VideoBlock;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Services\Design\Navigation;
use App\Services\Design\SiteDesignService;
use App\Support\ImpersonationSession;
use App\Support\Ssr\MonitoredSsrGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Inertia\Ssr\Gateway;
use Throwable;

/**
 * Class AppServiceProvider.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Core block types. Each one needs a matching component in
     * resources/js/website/blocks/registry.ts (checked by BlockRegistryParityTest).
     *
     * @var list<class-string<BlockType>>
     */
    public const BLOCK_TYPES = [
        HeroBlock::class,
        RichTextBlock::class,
        ImageBlock::class,
        SectionBlock::class,
        GalleryBlock::class,
        ImageTextBlock::class,
        FeatureGridBlock::class,
        CallToActionBlock::class,
        FaqBlock::class,
        TestimonialsBlock::class,
        VideoBlock::class,
        SpacerBlock::class,
        FilesBlock::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BlockRegistry::class, function ($app) {
            $registry = new BlockRegistry;

            foreach (self::BLOCK_TYPES as $type) {
                $registry->register($app->make($type));
            }

            return $registry;
        });

        $this->app->singleton(Gateway::class, MonitoredSsrGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The published website theme styles every page (website, sign-in
        // pages and member area); public pages also get its header and footer.
        View::composer('app', fn ($view) => $view->with([
            'themeCss' => app(SiteDesignService::class)->css(),
            'customCss' => app(SiteDesignService::class)->customCss('website'),
        ]));

        Inertia::share('design', function () {
            $request = request();

            if (! $request->routeIs('home', 'website.*', 'blog.*') && ! $request->attributes->has('design.preview') && $request->route() !== null) {
                return null;
            }

            try {
                return app(Navigation::class)->resolve(app(SiteDesignService::class)->forRequest());
            } catch (QueryException) {
                return null;
            }
        });

        // Visitors previewing an unpublished design see a banner to leave it.
        Inertia::share('designPreview', fn () => request()->attributes->has('design.preview_banner')
            ? [...request()->attributes->get('design.preview_banner'), 'exit_url' => route('design.preview.exit')]
            : null);

        // Stable type names for polymorphic columns (content versions, audit log).
        Relation::morphMap([
            Page::contentType() => Page::class,
            Post::contentType() => Post::class,
        ]);

        // Unlocking password-protected content: a few tries per minute for
        // each visitor and item, so passwords cannot be guessed quickly.
        RateLimiter::for('content-password', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip().'|'.$request->route('type').'|'.$request->route('id')));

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
