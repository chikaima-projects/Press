<?php

use App\Filament\Pages\SetUp;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Vite;

test('design theme tab screenshot', function () {
    Vite::useHotFile(storage_path('framework/testing/no-vite-hot-file'));
    $this->seed(DatabaseSeeder::class);
    Setting::query()->updateOrCreate(['key' => SetUp::SETTING], ['value' => 'true', 'type' => 'boolean', 'group' => 'siteSettings']);
    $this->actingAs(cmsUser('admin'));

    $page = visit('/admin/design')->resize(1440, 1100);
    $page->assertSee('Theme preset')->screenshot(false, 'design-theme');
    $page->click('Website type')->assertSee('Portfolio website')->screenshot(false, 'design-types');
    $page->click('Portfolio website')->assertSee('Switch to Portfolio website?')->screenshot(false, 'design-switch-modal');
});
