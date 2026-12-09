<?php

use App\Filament\Pages\Design;
use App\Models\DesignVersion;
use App\Models\Page;
use App\Models\User;
use App\Services\Design\CustomCss;
use App\Services\Design\DesignDocument;
use App\Services\Design\SiteDesignService;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->superAdmin = cmsUser('admin');
    $this->design = app(SiteDesignService::class);
});

/**
 * @return array<string, mixed>
 */
function withCustomCss(?string $website, ?string $admin = null): array
{
    return [...DesignDocument::defaults(), 'custom_css' => ['website' => $website, 'admin' => $admin]];
}

function publishCustomCss(User $actor, ?string $website, ?string $admin = null): void
{
    $design = app(SiteDesignService::class);
    $design->saveDraft($actor, withCustomCss($website, $admin), $design->state()->lock_version);
    $design->publish($actor, $design->state()->lock_version);
}

test('plain css is accepted, including https images and media queries', function () {
    expect(CustomCss::error('.hero { background: url(https://cdn.example.com/a.png) } @media (min-width: 40rem) { h1 { font-size: 4rem } }'))->toBeNull()
        ->and(CustomCss::error(null))->toBeNull();
});

test('css that could run code or leave its style element is rejected', function (string $css) {
    expect(CustomCss::error($css))->not->toBeNull();
})->with([
    'closing the style element' => ['h1{color:red}</style><script>alert(1)</script>'],
    'html comment' => ['<!-- x -->'],
    'import' => ['@import url(https://evil.example/x.css);'],
    'import hidden by a comment' => ['@im/* */port url(x.css);'],
    'javascript url' => ['a { background: url(javascript:alert(1)) }'],
    'escaped javascript' => ['a { background: url(java\\73 cript:alert(1)) }'],
    'expression' => ['a { width: expression(alert(1)) }'],
    'behavior' => ['a { behavior: url(x.htc) }'],
    'too long' => [str_repeat('a', CustomCss::MAX_LENGTH + 1)],
]);

test('unsafe css is refused when saving the design', function () {
    expect(fn () => $this->design->saveDraft($this->superAdmin, withCustomCss('</style>'), $this->design->state()->lock_version))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey('custom_css.website'));
});

test('published website css is printed last on visitor pages, and drafts are not', function () {
    publishContent(Page::class, pageInput(['slug' => 'about-us']));
    publishCustomCss($this->superAdmin, '.site-header { border-bottom: 4px solid hotpink; }');

    $html = $this->get('/about-us')->assertOk()->getContent();

    expect($html)->toContain('<style id="site-custom-css">.site-header { border-bottom: 4px solid hotpink; }</style>')
        ->and(strpos($html, 'site-custom-css'))->toBeGreaterThan(strpos($html, 'site-theme'));

    $this->design->saveDraft($this->superAdmin, withCustomCss('body { color: lime; }'), $this->design->state()->lock_version);

    $this->get('/about-us')->assertDontSee('color: lime', false);
});

test('admin css applies to the admin after publishing and ?safe-css skips it', function () {
    publishCustomCss($this->superAdmin, null, '.fi-sidebar { background: #fef3c7; }');

    $this->actingAs($this->superAdmin);

    $this->get('/admin/design')->assertOk()->assertSee('<style id="admin-custom-css">.fi-sidebar { background: #fef3c7; }</style>', false);
    $this->get('/admin/design?safe-css')->assertOk()->assertDontSee('admin-custom-css', false);
});

test('administrators can change website css but not admin css', function () {
    publishCustomCss($this->superAdmin, null, '.fi-topbar { display: none; }');
    $administrator = cmsUser('administrator');

    $this->design->saveDraft($administrator, withCustomCss('h1 { color: navy; }', '.fi-body { opacity: 0; }'), $this->design->state()->lock_version);

    expect($this->design->draft()['custom_css'])->toBe(['website' => 'h1 { color: navy; }', 'admin' => '.fi-topbar { display: none; }']);
});

test('the design page shows a css error on the field instead of saving', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(Design::class)
        ->set('data.custom_css.website', 'a{}</style>')
        ->call('saveDraft')
        ->assertHasErrors(['data.custom_css.website']);

    expect(DesignVersion::query()->count())->toBe(0);
});
