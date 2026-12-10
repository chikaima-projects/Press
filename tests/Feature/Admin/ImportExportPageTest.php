<?php

use App\Filament\Pages\ImportExport;
use App\Jobs\ExportWebsite;
use App\Models\Page;
use App\Services\Portability\SiteExporter;
use App\Templates\StarterTemplates;
use App\Templates\TemplateInstaller;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('public');
    Storage::fake('local');
    $this->admin = cmsUser('admin');
});

test('only super admins see the page', function () {
    $this->actingAs($this->admin)->get(ImportExport::getUrl())->assertOk()
        ->assertSee('Corporate website')->assertSee('Editorial blog')->assertSee('SaaS landing page')->assertSee('Portfolio website');
});

test('other staff cannot open it', function () {
    $this->actingAs(cmsUser('administrator'))->get(ImportExport::getUrl())->assertForbidden();
});

test('a template is installed from the page with the choices made in the dialog', function () {
    $this->actingAs($this->admin);

    Livewire::test(ImportExport::class)
        ->callAction('useTemplate', ['design' => true, 'homepage' => true, 'publish' => false], ['template' => 'saas'])
        ->assertHasNoActionErrors()
        ->assertNotified('SaaS landing page installed');

    expect(Page::query()->where('draft_slug', 'pricing')->exists())->toBeTrue()
        ->and(Page::query()->whereNotNull('published_version_id')->count())->toBe(0);
});

test('an export is created, listed, downloaded and deleted', function () {
    $this->actingAs($this->admin);
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('blog'));

    $page = Livewire::test(ImportExport::class)->callAction('export', ['with_media' => false])->assertNotified();
    $exports = $page->instance()->exports();

    expect($exports)->toHaveCount(1)
        ->and($exports[0]['name'])->toMatch(ExportWebsite::FILE_PATTERN);

    $page->call('download', $exports[0]['name'])->assertFileDownloaded($exports[0]['name']);
    $page->call('deleteExport', $exports[0]['name']);
    expect($page->instance()->exports())->toBe([]);

    // Only export files can be fetched, never another path.
    Livewire::test(ImportExport::class)->call('download', '../../.env')->assertStatus(404);
});

test('an upload is checked first and only then imported', function () {
    $this->actingAs($this->admin);
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('portfolio'));
    $path = app(SiteExporter::class)->export($this->admin);
    $file = UploadedFile::fake()->createWithContent('site.zip', file_get_contents($path));
    @unlink($path);
    $pages = Page::query()->count();

    $page = Livewire::test(ImportExport::class)
        ->fillForm(['file' => $file, 'conflicts' => 'rename'])
        ->assertActionDisabled('import')
        ->call('checkImport')
        ->assertSet('report.ok', true)
        ->assertSet('report.dry_run', true)
        ->assertSee('Ready to import')
        ->assertSee('/about → /about-2');

    expect(Page::query()->count())->toBe($pages);

    $page->assertActionEnabled('import')->callAction('import')->assertNotified('Import finished');

    expect(Page::query()->count())->toBe($pages * 2);
});

test('a file that is not an export is explained, not crashed on', function () {
    $this->actingAs($this->admin);

    Livewire::test(ImportExport::class)
        ->fillForm(['file' => UploadedFile::fake()->createWithContent('site.zip', 'not a zip'), 'conflicts' => 'rename'])
        ->call('checkImport')
        ->assertSet('report.ok', false)
        ->assertSee('not a Press by C export');
});
