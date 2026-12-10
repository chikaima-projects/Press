<?php

namespace App\Templates;

use App\Models\ContentVersion;
use App\Models\Media;
use App\Models\MediaReference;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Services\Media\MediaLibrary;
use App\Services\Search\SearchIndex;
use App\Services\Website\Homepage;
use App\Services\Website\PublicCache;
use App\Templates\Types\StarterHomepageTemplate;
use Illuminate\Support\Facades\DB;

/**
 * The homepage a new site starts with. It is an ordinary page made from the
 * Starter homepage template, so it can be edited like any other; while it is
 * untouched, a template chosen at setup can take its place.
 */
final class StarterHomepage
{
    public function __construct(
        private readonly TemplateInstaller $installer,
        private readonly Homepage $homepage,
        private readonly MediaLibrary $media,
    ) {}

    public function template(): StarterHomepageTemplate
    {
        return new StarterHomepageTemplate;
    }

    /**
     * Install the starter homepage on a site with no pages and no homepage.
     * Returns the new page's ID, or null when the site already had content.
     */
    public function installIfNew(User $actor): ?int
    {
        if (Page::query()->withTrashed()->exists() || $this->homepage->configuredId() !== null) {
            return null;
        }

        $template = $this->template();

        return $this->installer->install($actor, $template, [
            'conflicts' => TemplateInstaller::SKIP,
            // A design someone has already worked on is kept.
            'design' => ! $this->installer->plan($template)['design_customised'],
            'homepage' => true,
            'publish' => true,
        ])['homepage'];
    }

    /**
     * The starter page, if it is exactly as it was installed.
     */
    public function untouched(): ?Page
    {
        $page = Page::query()->withTrashed()
            ->where(fn ($query) => $query->where('draft_slug', 'home')->orWhere('published_slug', 'home'))
            ->first();

        if ($page === null) {
            return null;
        }

        $versions = $page->versions()->get(['id', 'change_description']);

        return $versions->count() === 1 && $versions->first()?->change_description === $this->changeDescription() ? $page : null;
    }

    /**
     * Whether the site has content other than the untouched starter page.
     */
    public function siteHasOtherContent(): bool
    {
        $starter = $this->untouched();

        return Page::query()->withTrashed()->when($starter, fn ($query) => $query->whereKeyNot($starter->getKey()))->exists()
            || Post::query()->withTrashed()->exists();
    }

    /**
     * Remove the untouched starter page and its pictures, so a template's own
     * home page can use the address. Edited starter pages are never removed.
     */
    public function removeIfUntouched(User $actor): bool
    {
        $page = $this->untouched();

        if ($page === null) {
            return false;
        }

        $versionIds = $page->versions()->pluck('id');
        $mediaIds = MediaReference::query()->whereIn('content_version_id', $versionIds)->distinct()->pluck('media_id');

        DB::transaction(function () use ($page, $versionIds): void {
            if ($this->homepage->configuredId() === $page->getKey()) {
                Setting::query()->where('key', Homepage::SETTING)->first()?->update(['value' => null]);
            }

            // The page points at its versions, so it goes first; their media references follow them.
            $page->forceDelete();
            ContentVersion::query()->whereKey($versionIds)->delete();
            app(SearchIndex::class)->remove($page->getMorphClass(), (int) $page->getKey());
        });

        Media::query()->whereKey($mediaIds)->get()
            ->reject(fn (Media $media) => $media->references()->exists())
            ->each(fn (Media $media) => $this->media->delete($actor, $media));

        app(PublicCache::class)->flush();

        return true;
    }

    private function changeDescription(): string
    {
        return 'Created from the '.$this->template()->name().' template';
    }
}
