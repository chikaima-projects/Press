<?php

namespace App\Services\Website;

use App\Enums\ContentVisibility;
use App\Models\Page;
use App\Models\Setting;

/**
 * The page shown at "/". Administrators choose it in Site Settings; when
 * nothing is chosen, or the chosen page stops being eligible, the built-in
 * starter homepage is shown instead.
 */
class Homepage
{
    public const SETTING = 'site.homepage_page_id';

    /**
     * Only a live, public page with content may be the homepage.
     */
    public function isEligible(?Page $page): bool
    {
        if (! $page || ! $page->isLive() || $page->trashed()) {
            return false;
        }

        $version = $page->publishedVersion;

        return $page->published_visibility === ContentVisibility::Public
            && $version !== null
            && ! empty($version->get('blocks'));
    }

    /**
     * The configured homepage, or null for the starter homepage.
     */
    public function page(): ?Page
    {
        $id = $this->configuredId();

        if ($id === null) {
            return null;
        }

        $page = Page::query()->with('publishedVersion')->find($id);

        return $this->isEligible($page) ? $page : null;
    }

    public function configuredId(): ?int
    {
        $value = Setting::getValue(self::SETTING);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    public function isHomepage(Page $page): bool
    {
        return $this->configuredId() === $page->getKey();
    }

    /**
     * Pages an administrator may choose, keyed by ID.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        return Page::query()
            ->listed()
            ->with('publishedVersion')
            ->orderBy('published_slug')
            ->get()
            ->filter(fn (Page $page) => $this->isEligible($page))
            ->mapWithKeys(fn (Page $page) => [
                $page->getKey() => $page->publishedVersion->get('title')." (/{$page->published_slug})",
            ])
            ->all();
    }
}
