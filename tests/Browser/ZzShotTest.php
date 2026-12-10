<?php

use App\Filament\Pages\SetUp;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Support\Facades\Vite;

beforeEach(function () {
    Vite::useHotFile(storage_path('framework/testing/no-vite-hot-file'));
    Setting::query()->updateOrCreate(['key' => SetUp::SETTING], ['value' => 'true', 'type' => 'boolean', 'group' => 'siteSettings']);
});

test('shots', function () {
    $this->actingAs(cmsUser('admin'));
    $role = Role::query()->where('name', 'editor')->firstOrFail();
    visit('/admin/shield/roles/'.$role->id.'/edit')->resize(1440, 1400)->assertNoJavaScriptErrors()->screenshot(true, 'roles-after');
    visit('/admin/shield/roles/create')->resize(1440, 900)->assertSee('Select all')->screenshot(false, 'roles-create');
    visit('/admin/import-export')->resize(1440, 900)->assertDontSee('Starter templates')->screenshot(false, 'import-export');
    visit('/admin/site-settings')->resize(1440, 900)->click('Logo')->screenshot(false, 'logo-settings');
});
