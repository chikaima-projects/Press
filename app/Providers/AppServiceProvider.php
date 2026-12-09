<?php

namespace App\Providers;

use App\Blocks\BlockRegistry;
use App\Blocks\BlockType;
use App\Blocks\Types\AnnouncementBlock;
use App\Blocks\Types\AuthorBlock;
use App\Blocks\Types\CallToActionBlock;
use App\Blocks\Types\ContactDetailsBlock;
use App\Blocks\Types\FaqBlock;
use App\Blocks\Types\FeatureGridBlock;
use App\Blocks\Types\FilesBlock;
use App\Blocks\Types\FormBlock;
use App\Blocks\Types\GalleryBlock;
use App\Blocks\Types\HeroBlock;
use App\Blocks\Types\ImageBlock;
use App\Blocks\Types\ImageTextBlock;
use App\Blocks\Types\LogosBlock;
use App\Blocks\Types\OpeningHoursBlock;
use App\Blocks\Types\PortfolioBlock;
use App\Blocks\Types\PostListBlock;
use App\Blocks\Types\PricingTableBlock;
use App\Blocks\Types\ReusableSectionBlock;
use App\Blocks\Types\RichTextBlock;
use App\Blocks\Types\SectionBlock;
use App\Blocks\Types\ServicesBlock;
use App\Blocks\Types\SocialLinksBlock;
use App\Blocks\Types\SpacerBlock;
use App\Blocks\Types\StatsBlock;
use App\Blocks\Types\TableOfContentsBlock;
use App\Blocks\Types\TeamBlock;
use App\Blocks\Types\TestimonialsBlock;
use App\Blocks\Types\VideoBlock;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\ReusableSection;
use App\Models\Setting;
use App\Models\Tag;
use App\Services\Analytics\AnalyticsIntegrations;
use App\Services\Design\Navigation;
use App\Services\Design\SiteDesignService;
use App\Services\Search\DatabaseSearch;
use App\Services\Search\SearchEngine;
use App\Services\Search\SearchIndex;
use App\Services\Website\PublicCache;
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
        ServicesBlock::class,
        TeamBlock::class,
        LogosBlock::class,
        StatsBlock::class,
        PortfolioBlock::class,
        ContactDetailsBlock::class,
        OpeningHoursBlock::class,
        SocialLinksBlock::class,
        AnnouncementBlock::class,
        PostListBlock::class,
        AuthorBlock::class,
        TableOfContentsBlock::class,
        FormBlock::class,
        PricingTableBlock::class,
        ReusableSectionBlock::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Public site search. Bind another SearchEngine to use a search service.
        $this->app->bindIf(SearchEngine::class, DatabaseSearch::class);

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

        // Outside analytics for the public layout: checked identifiers only, never script code.
        Inertia::share('analytics', fn () => app(AnalyticsIntegrations::class)->forWebsite());

        // Visitors previewing an unpublished design see a banner to leave it.
        Inertia::share('designPreview', fn () => request()->attributes->has('design.preview_banner')
            ? [...request()->attributes->get('design.preview_banner'), 'exit_url' => route('design.preview.exit')]
            : null);

        // Public website data (sitemap, feed, sections) is rebuilt when what it shows changes.
        foreach ([Setting::class, Category::class, Tag::class, Redirect::class, Media::class] as $model) {
            $model::saved(fn () => app(PublicCache::class)->flush());
            $model::deleted(fn () => app(PublicCache::class)->flush());
        }

        // Search shows category and tag names, so renaming one updates its posts.
        foreach ([Category::class, Tag::class] as $model) {
            $model::saved(function (Category|Tag $term): void {
                if ($term->wasChanged('name')) {
                    $term->posts()->lazyById(200)->each(fn (Post $post) => app(SearchIndex::class)->sync($post));
                }
            });
        }

        // Stable type names for polymorphic columns (content versions, audit log).
        Relation::morphMap([
            Page::contentType() => Page::class,
            Post::contentType() => Post::class,
            ReusableSection::MORPH => ReusableSection::class,
        ]);

        // Website forms: a few tries a minute per visitor and form, and a cap per hour.
        RateLimiter::for('form-submissions', fn (Request $request) => [
            Limit::perMinute(5)->by('form:'.$request->route('form').'|'.$request->ip()),
            Limit::perHour(30)->by('forms:'.$request->ip()),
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
