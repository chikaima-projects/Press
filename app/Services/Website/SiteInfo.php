<?php

namespace App\Services\Website;

use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Public website identity from Site Settings, with safe defaults.
 */
class SiteInfo
{
    public function name(): string
    {
        return (string) (Setting::getValue('site.name') ?: config('site-defaults.site.name', 'Press by C'));
    }

    public function description(): string
    {
        return (string) (Setting::getValue('site.description') ?: '');
    }

    /**
     * Absolute URL of the logo, for structured data and social cards.
     */
    public function logoUrl(): string
    {
        $logo = (string) (Setting::getValue('site.logo') ?: '/logos/logo.png');

        if (Str::startsWith($logo, ['http://', 'https://'])) {
            return $logo;
        }

        return url(Str::start($logo, '/'));
    }

    public function postsPerPage(): int
    {
        return max(1, min(48, (int) (Setting::getValue('blog.posts_per_page') ?: 9)));
    }

    /**
     * @return 'grid'|'list'
     */
    public function blogLayout(): string
    {
        return Setting::getValue('blog.layout') === 'list' ? 'list' : 'grid';
    }

    /**
     * Data every public page receives.
     *
     * @return array{name: string, description: string, logo: string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name(),
            'description' => $this->description(),
            'logo' => $this->logoUrl(),
        ];
    }
}
