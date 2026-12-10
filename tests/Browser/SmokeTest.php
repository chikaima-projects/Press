<?php

use App\Filament\Pages\SetUp;
use App\Models\Setting;

it('opens the admin', function () {
    Setting::query()->updateOrCreate(['key' => SetUp::SETTING], ['value' => 'true', 'type' => 'boolean', 'group' => 'siteSettings']);
    $this->actingAs(cmsUser('admin'));

    visit('/admin/pages')->assertSee('Pages')->assertNoJavaScriptErrors();
});
