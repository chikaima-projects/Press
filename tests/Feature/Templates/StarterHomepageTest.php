<?php

use App\Filament\Pages\SetUp;
use App\Models\Media;
use App\Models\Page;
use App\Models\Setting;
use App\Services\Content\ContentDraftService;
use App\Services\Design\SiteDesignService;
use App\Services\Website\Homepage;
use App\Services\Website\Seo;
use App\Templates\StarterHomepage;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

test('a fresh install gets a real, published Home page as its homepage', function () {
    $this->seed(DatabaseSeeder::class);

    $home = Page::query()->sole();

    expect($home->published_slug)->toBe('home')
        ->and(app(Homepage::class)->configuredId())->toBe($home->id)
        ->and(collect($home->publishedVersion->get('blocks'))->pluck('type')->all())
        ->toBe(['hero', 'feature_grid', 'image_text', 'feature_grid', 'feature_grid', 'feature_grid', 'call_to_action'])
        ->and(Media::query()->count())->toBe(2);

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('website/page')
        ->where('page.title', 'Home')
        ->where('page.blocks.0.data.heading', 'A home for everything you are building'));

    // The menu links to the page's sections.
    $menu = collect(app(SiteDesignService::class)->published()['menus'])->firstWhere('name', 'Main menu');
    expect(collect($menu['items'])->pluck('anchor')->all())->toBe(['about', 'services', 'uses', 'contact']);
});

test('seeding again adds nothing more', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Page::query()->count())->toBe(1)->and(Media::query()->count())->toBe(2);
});

test('a site that already has pages, or a homepage, is left alone', function () {
    $admin = cmsUser('admin');
    publishContent(Page::class, pageInput(['slug' => 'about']), $admin);

    expect(app(StarterHomepage::class)->installIfNew($admin))->toBeNull()
        ->and(Page::query()->count())->toBe(1);
});

test('choosing a template at setup replaces the untouched starter homepage', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->seed(DatabaseSeeder::class);
    $admin = cmsUser('admin');
    $this->actingAs($admin);

    Livewire::test(SetUp::class)
        ->fillForm([
            'site_name' => 'Brightline', 'description' => 'Advice for growing companies.', 'language' => 'en', 'timezone' => 'UTC',
            'name' => 'Ruth Owner', 'email' => 'ruth@brightline.test', 'email_confirmation' => 'ruth@brightline.test',
            'password' => 'A-much-better-pass-42', 'password_confirmation' => 'A-much-better-pass-42',
            'template' => 'saas', 'preset' => 'bold', 'homepage' => 'template',
        ])
        ->call('finish')
        ->assertHasNoFormErrors();

    $home = Page::query()->where('published_slug', 'home')->sole();

    expect(app(Homepage::class)->configuredId())->toBe($home->id)
        ->and($home->publishedVersion->get('blocks')[0]['type'])->toBe('announcement')
        ->and(Page::query()->withTrashed()->where('published_slug', 'home-2')->exists())->toBeFalse()
        // The starter's two pictures went with it.
        ->and(Media::query()->where('filename', 'welcome.jpg')->exists())->toBeFalse();
});

test('an edited starter homepage is never removed', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = cmsUser('admin');
    $home = Page::query()->sole();
    app(ContentDraftService::class)->saveDraft($admin, $home, ['title' => 'Our home', 'slug' => 'home', 'blocks' => $home->draftVersion->get('blocks')], $home->lock_version);

    expect(app(StarterHomepage::class)->untouched())->toBeNull()
        ->and(app(StarterHomepage::class)->removeIfUntouched($admin))->toBeFalse()
        ->and(Page::query()->count())->toBe(1);
});

test('without any homepage, visitors see a short placeholder and staff a hint', function () {
    Setting::query()->where('key', Homepage::SETTING)->delete();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('website/no-homepage'));
    $this->actingAs(cmsUser('admin'))->get('/')->assertInertia(fn (Assert $page) => $page
        ->component('website/no-homepage')
        ->where('auth.can_access_admin', true));
});

test('pictures on this server use site-relative links, so they load at any address; social previews get a full one', function () {
    config(['app.url' => 'http://localhost']);
    $this->seed(DatabaseSeeder::class);
    $media = Media::query()->firstOrFail();

    expect($media->url())->toStartWith('/storage/demo/starter/');

    $seo = app(Seo::class)->page(['image' => $media->url()])->toArray();
    expect($seo['og']['image'])->toBe(url($media->url()));
});

test('sample pictures are kept in the demo folder, apart from the site\'s own uploads', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Media::query()->pluck('path')->all())->each->toStartWith('demo/starter/');
    Media::query()->each(fn (Media $media) => Storage::disk($media->disk)->assertExists($media->path));
});
