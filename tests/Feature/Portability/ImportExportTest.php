<?php

use App\Enums\CommentStatus;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Media;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Post;
use App\Models\ReusableSection;
use App\Models\Setting;
use App\Services\Content\ContentDraftService;
use App\Services\Content\ContentPublisher;
use App\Services\Content\ReusableSections;
use App\Services\Design\SiteDesignService;
use App\Services\Portability\ExportFormat;
use App\Services\Portability\ImportException;
use App\Services\Portability\SiteExporter;
use App\Services\Portability\SiteImporter;
use App\Services\Website\Homepage;
use App\Templates\StarterTemplates;
use App\Templates\TemplateInstaller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->admin = cmsUser('admin');
    $GLOBALS['portability_files'] = [];
});

afterEach(function () {
    foreach ($GLOBALS['portability_files'] ?? [] as $file) {
        @unlink($file);
    }
});

function exportSite(bool $withMedia = true): string
{
    $path = app(SiteExporter::class)->export(test()->admin, $withMedia);
    $GLOBALS['portability_files'][] = $path;

    return $path;
}

/**
 * @param  array<string, string>  $entries
 */
function archiveWith(array $entries): string
{
    $path = tempnam(sys_get_temp_dir(), 'cp-test-');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);

    foreach ($entries as $name => $contents) {
        $zip->addFromString($name, $contents);
    }

    $zip->close();
    $GLOBALS['portability_files'][] = $path;

    return $path;
}

function readArchive(string $path): array
{
    $zip = new ZipArchive;
    $zip->open($path);
    $content = json_decode($zip->getFromName('content.json'), true);
    $manifest = json_decode($zip->getFromName('manifest.json'), true);
    $names = [];

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $names[] = $zip->getNameIndex($i);
    }

    $zip->close();

    return [$manifest, $content, $names];
}

/** Empty the website, as a fresh install on another server would be. */
function wipeWebsite(): void
{
    // Children before parents: SQLite cannot pause foreign keys inside the test transaction.
    foreach (['comments', 'media_references', 'audit_events', 'preview_tokens', 'design_preview_tokens', 'category_post', 'post_tag', 'content_plan', 'search_documents', 'redirects', 'page_views', 'pages', 'posts', 'reusable_sections', 'site_designs', 'design_versions', 'theme_presets', 'content_versions', 'form_submissions', 'forms', 'media', 'categories', 'tags'] as $table) {
        DB::table($table)->delete();
    }

    Setting::query()->where('key', Homepage::SETTING)->delete();
    Storage::fake('public');
    Storage::fake('local');
}

function importSite(string $path, array $options = []): array
{
    return app(SiteImporter::class)->import(test()->admin, $path, $options);
}

test('an export holds the content and none of the secrets', function () {
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('corporate'));
    $page = app(ContentDraftService::class)->create($this->admin, Page::class, ['title' => 'Members', 'slug' => 'members-only', 'visibility' => 'password', 'password' => 'hunter22', 'blocks' => []]);
    $form = Form::query()->first();
    $form->update(['notify_emails' => ['owner@private.test']]);
    FormSubmission::query()->create(['form_id' => $form->id, 'form_name' => $form->name, 'form_version' => 1, 'fields' => [], 'data' => json_encode(['email' => 'visitor@private.test']), 'fingerprint' => str_repeat('a', 64)]);
    NewsletterSubscriber::query()->forceCreate(['email' => 'reader@private.test', 'status' => 'confirmed']);
    Setting::query()->updateOrCreate(['key' => 'payments.stripe.secret_key'], ['value' => 'sk_live_secret', 'type' => 'string', 'group' => 'payments']);

    $path = exportSite();
    [$manifest, $content, $names] = readArchive($path);
    $raw = file_get_contents($path);

    expect($manifest)->format->toBe(ExportFormat::FORMAT)->version->toBe(ExportFormat::VERSION)->media_files->toBeTrue()
        ->and(count($content['pages']))->toBe(6)
        ->and(count($content['posts']))->toBe(2)
        ->and(count($content['media']))->toBe(Media::query()->count())
        ->and($names)->toContain('media/'.Media::query()->first()->id.'.jpg')
        ->and($content['design']['published'])->not->toBeNull()
        ->and(array_keys($content['settings']))->each->toBeIn(ExportFormat::SETTINGS);

    $json = json_encode($content);
    expect($json)->not->toContain('password_hash')
        ->not->toContain('hunter22')
        ->not->toContain('owner@private.test')
        ->not->toContain('visitor@private.test')
        ->not->toContain('reader@private.test')
        ->not->toContain('sk_live_secret')
        ->and($raw)->not->toContain($this->admin->password);
});

test('an export can leave the media files out', function () {
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('portfolio'));

    [$manifest, $content, $names] = readArchive(exportSite(withMedia: false));

    expect($manifest['media_files'])->toBeFalse()
        ->and($names)->toBe(['manifest.json', 'content.json'])
        ->and($content['media'][0]['file'])->toBeNull();
});

test('a website moves to a fresh install with every reference pointing at the new records', function () {
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('corporate'));
    $section = app(ReusableSections::class)->create($this->admin, 'Promo', [['type' => 'call_to_action', 'data' => ['variant' => 'centered', 'heading' => 'Shared promo', 'buttons' => [['label' => 'Go', 'url' => '/contact', 'style' => 'primary']]]]]);
    app(ReusableSections::class)->publish($this->admin, $section, $section->lock_version);
    $about = Page::query()->where('published_slug', 'about')->sole();
    $input = app(ContentDraftService::class)->inputFromSnapshot($about->draftVersion->content);
    $input['blocks'][] = ['type' => 'reusable_section', 'data' => ['section_id' => $section->id]];
    app(ContentDraftService::class)->saveDraft($this->admin, $about, $input, $about->lock_version);
    app(ContentPublisher::class)->publish($this->admin, $about->fresh());

    // A draft change that is not live yet travels as a draft.
    $services = Page::query()->where('published_slug', 'services')->sole();
    app(ContentDraftService::class)->saveDraft($this->admin, $services, [...app(ContentDraftService::class)->inputFromSnapshot($services->draftVersion->content), 'title' => 'Services (new draft)'], $services->lock_version);

    $path = exportSite();
    wipeWebsite();
    // Something else now owns the old IDs, so mapping is really tested.
    Media::query()->count();
    Category::query()->create(['name' => 'Filler', 'slug' => 'filler']);

    $report = importSite($path, ['design' => true, 'settings' => true]);

    expect($report)->ok->toBeTrue()->errors->toBe([])->renamed->toBe([])
        ->and($report['created'])->toMatchArray(['pages' => 5, 'posts' => 2, 'sections' => 1, 'forms' => 1, 'media' => 6, 'categories' => 2, 'tags' => 2]);

    $home = Page::query()->where('published_slug', 'home')->sole();
    expect(app(Homepage::class)->configuredId())->toBe($home->id);
    $this->get('/')->assertOk()->assertSee('Clear advice for growing companies');
    $this->get('/about')->assertOk()->assertSee('Shared promo');
    $this->get('/contact')->assertOk()->assertSee('Send us a message');
    $this->get('/blog/three-signs-your-plan-needs-a-refresh')->assertOk();

    $hero = collect($home->publishedVersion->content['blocks'])->firstWhere('type', 'hero');
    expect(Media::query()->find($hero['data']['image_id']))->not->toBeNull();

    $contact = Page::query()->where('published_slug', 'contact')->sole();
    expect(collect($contact->publishedVersion->content['blocks'])->firstWhere('type', 'form')['data']['form_id'])->toBe(Form::query()->sole()->id);

    $post = Post::query()->where('published_slug', 'three-signs-your-plan-needs-a-refresh')->sole();
    expect($post->publishedVersion->content['category_ids'])->toBe([Category::query()->where('slug', 'insights')->sole()->id])
        ->and($post->publishedVersion->content['author_id'])->toBe($this->admin->id);

    $services = Page::query()->where('published_slug', 'services')->sole();
    expect($services->publishedVersion->content['title'])->toBe('Services')
        ->and($services->draftVersion->content['title'])->toBe('Services (new draft)');

    $menu = collect(app(SiteDesignService::class)->published()['menus'])->firstWhere('name', 'Main menu');
    expect(collect($menu['items'])->firstWhere('label', 'About')['target'])->toBe(Page::query()->where('published_slug', 'about')->sole()->id)
        ->and(ReusableSection::query()->sole()->published_version_id)->not->toBeNull();
});

test('a dry run reports what would happen and changes nothing', function () {
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('blog'));
    $path = exportSite();
    $counts = fn () => [Page::query()->count(), Post::query()->count(), Media::query()->count(), Form::query()->count(), count(Storage::disk('public')->allFiles())];
    $before = $counts();

    $report = importSite($path, ['dry_run' => true]);

    expect($report)->ok->toBeTrue()->dry_run->toBeTrue()
        ->and($report['renamed'])->toHaveKey('/about')
        ->and($report['created']['pages'])->toBe(3)
        ->and($counts())->toBe($before);
});

test('importing next to existing content never overwrites it', function () {
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('blog'));
    $path = exportSite();
    $about = Page::query()->where('published_slug', 'about')->sole();
    $version = $about->published_version_id;

    $renamed = importSite($path);
    expect($renamed['renamed'])->toMatchArray(['/about' => '/about-2', '/blog/in-praise-of-slow-mornings' => '/blog/in-praise-of-slow-mornings-2'])
        ->and($renamed['reused'])->toMatchArray(['media' => 5, 'categories' => 3, 'tags' => 4])
        ->and($about->fresh()->published_version_id)->toBe($version)
        ->and(Category::query()->count())->toBe(3);
    $this->get('/about-2')->assertOk();

    $skipped = importSite($path, ['conflicts' => SiteImporter::SKIP]);
    expect($skipped['created']['pages'])->toBe(0)
        ->and($skipped['skipped'])->toHaveCount(8);
});

test('the design and settings stay unless the import is asked to replace them', function () {
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('saas'));
    $path = exportSite();
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('portfolio'), ['conflicts' => TemplateInstaller::RENAME]);
    Setting::query()->updateOrCreate(['key' => 'site.name'], ['value' => 'Mine', 'type' => 'string', 'group' => 'site']);
    $design = app(SiteDesignService::class)->published();
    $home = app(Homepage::class)->configuredId();

    importSite($path);

    expect(app(SiteDesignService::class)->published())->toBe($design)
        ->and(Setting::getValue('site.name'))->toBe('Mine')
        ->and(app(Homepage::class)->configuredId())->toBe($home);
});

test('imported settings are checked here, whatever the file says about them', function () {
    [$manifest, $content] = readArchive(exportSite(withMedia: false));
    $content['settings'] = [
        // A locale the translator refuses would break every request.
        'site.language' => ['value' => '../x', 'type' => 'string'],
        'site.name' => ['value' => str_repeat('a', 300), 'type' => 'string'],
        // The type comes from the server, never the file.
        'features.blog' => ['value' => 'false', 'type' => 'string'],
        'site.timezone' => ['value' => 'Europe/Paris', 'type' => 'boolean'],
        'privacy.consent_required' => ['value' => 'false', 'type' => 'boolean'],
    ];
    Setting::query()->updateOrCreate(['key' => 'site.language'], ['value' => 'en', 'type' => 'string', 'group' => 'site']);
    Setting::query()->updateOrCreate(['key' => 'site.name'], ['value' => 'Mine', 'type' => 'string', 'group' => 'site']);

    $report = importSite(archiveWith(['manifest.json' => json_encode($manifest), 'content.json' => json_encode($content)]), ['settings' => true]);

    expect($report['ok'])->toBeTrue()
        ->and(Setting::getValue('site.language'))->toBe('en')
        ->and(Setting::getValue('site.name'))->toBe('Mine')
        ->and(Setting::query()->where('key', 'features.blog')->value('type'))->toBe('boolean')
        ->and(Setting::getBooleanValue('features.blog', true))->toBeFalse()
        ->and(Setting::query()->where('key', 'site.timezone')->value('type'))->toBe('string')
        ->and(Setting::getValue('site.timezone'))->toBe('Europe/Paris')
        ->and(implode("\n", $report['warnings']))
        ->toContain('site.language was not imported')
        ->toContain('site.name was not imported')
        ->toContain('turns off the request for consent');
});

test('a stored language the site does not support falls back to English instead of failing', function () {
    Setting::query()->updateOrCreate(['key' => 'site.language'], ['value' => '../x', 'type' => 'string', 'group' => 'site']);

    $this->get('/')->assertOk();
    expect(app()->getLocale())->toBe('en');
});

test('importing a design keeps the custom CSS this site already has', function () {
    $designs = app(SiteDesignService::class);
    $mine = ['website' => '.mine { color: red; }', 'admin' => '.fi-topbar { outline: 0; }'];
    $designs->saveDraft($this->admin, [...$designs->draft(), 'custom_css' => ['website' => '.theirs { color: blue; }', 'admin' => '.fi-main { display: none; }']], $designs->state()->lock_version, 'test');
    $designs->publish($this->admin, $designs->state()->lock_version);
    $path = exportSite(withMedia: false);

    $designs->saveDraft($this->admin, [...$designs->draft(), 'custom_css' => $mine], $designs->state()->lock_version, 'test');
    $designs->publish($this->admin, $designs->state()->lock_version);

    $report = importSite($path, ['design' => true]);

    expect($report['ok'])->toBeTrue()
        ->and($designs->published()['custom_css'])->toBe($mine)
        ->and($designs->draft()['custom_css'])->toBe($mine)
        ->and(implode("\n", $report['warnings']))->toContain('Custom CSS in the file was not imported');
});

test('an export without its optional details still imports, with a report rather than a crash', function () {
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('blog'));
    [$manifest, $content] = readArchive(exportSite(withMedia: false));

    foreach ($content['media'] as $i => $item) {
        unset($content['media'][$i]['checksum'], $content['media'][$i]['file'], $content['media'][$i]['alt_text'], $content['media'][$i]['caption']);
    }

    foreach (['pages', 'posts'] as $group) {
        foreach ($content[$group] as $i => $item) {
            unset($content[$group][$i]['draft']);
        }
    }

    wipeWebsite();
    $report = importSite(archiveWith(['manifest.json' => json_encode($manifest), 'content.json' => json_encode($content)]));

    expect($report['ok'])->toBeTrue()
        ->and(Page::query()->count())->toBe(count($content['pages']))
        ->and(Post::query()->count())->toBe(count($content['posts']));
});

test('an import with a problem is rolled back completely and says what is wrong', function () {
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('corporate'));
    [$manifest, $content] = readArchive(exportSite(withMedia: false));
    $content['pages'][1]['published']['blocks'][0]['data']['heading'] = '';
    wipeWebsite();

    $report = importSite(archiveWith(['manifest.json' => json_encode($manifest), 'content.json' => json_encode($content)]));

    expect($report['ok'])->toBeFalse()
        // Every problem is listed, not just the first.
        ->and(implode("\n", $report['errors']))->toContain('Page “About us”: The heading field is required')->toContain('Page “Home”')
        ->and(Page::query()->count())->toBe(0)
        ->and(Form::query()->count())->toBe(0)
        ->and($report['warnings'])->not->toBeEmpty(); // pictures were not in the export
});

test('password-protected content arrives private', function () {
    app(ContentDraftService::class)->create($this->admin, Page::class, ['title' => 'Secret', 'slug' => 'secret', 'visibility' => 'password', 'password' => 'hunter22', 'blocks' => []]);
    $path = exportSite();
    wipeWebsite();

    $report = importSite($path);

    expect($report['ok'])->toBeTrue()
        ->and(Page::query()->sole()->draftVersion->content['visibility'])->toBe('private')
        ->and($report['warnings'][0])->toContain('password');
});

test('files that are not exports are refused before anything is read', function (array $entries, string $message) {
    expect(fn () => importSite(archiveWith($entries)))->toThrow(ImportException::class, $message);
})->with([
    'path traversal' => [['manifest.json' => '{}', 'content.json' => '{}', '../../.env' => 'APP_KEY=x'], 'not part of an export'],
    'absolute path' => [['manifest.json' => '{}', 'content.json' => '{}', '/etc/passwd' => 'x'], 'not part of an export'],
    'php file' => [['manifest.json' => '{}', 'content.json' => '{}', 'media/1.php' => '<?php echo 1;'], 'not part of an export'],
    'no manifest' => [['content.json' => '{}'], 'no manifest.json'],
    'other format' => [['manifest.json' => '{"format":"wordpress","version":1}', 'content.json' => '{}'], 'not a Press by C export'],
    'newer version' => [['manifest.json' => '{"format":"press-by-c-export","version":99}', 'content.json' => '{}'], 'newer version'],
    'broken content' => [['manifest.json' => '{"format":"press-by-c-export","version":1}', 'content.json' => '{"pages":"nope"}'], 'not valid'],
]);

test('a file that is not a zip is refused', function () {
    $path = tempnam(sys_get_temp_dir(), 'cp-test-');
    file_put_contents($path, 'just text');
    $GLOBALS['portability_files'][] = $path;

    importSite($path);
})->throws(ImportException::class, 'not a Press by C export');

test('a media file is checked like any upload, whatever its name says', function () {
    $manifest = ['format' => 'press-by-c-export', 'version' => 1];
    $content = ['settings' => [], 'categories' => [], 'tags' => [], 'forms' => [], 'sections' => [], 'posts' => [], 'pages' => [], 'theme_presets' => [], 'design' => [],
        'media' => [['id' => 1, 'filename' => 'photo.jpg', 'alt_text' => null, 'caption' => null, 'visibility' => 'public', 'checksum' => null, 'file' => 'media/1.jpg']]];

    $report = importSite(archiveWith(['manifest.json' => json_encode($manifest), 'content.json' => json_encode($content), 'media/1.jpg' => '<?php system($_GET["c"]);']));

    expect($report['ok'])->toBeTrue()
        ->and(Media::query()->count())->toBe(0)
        ->and($report['warnings'][0])->toContain('not allowed');
});

test('only super admins can export or import', function () {
    $administrator = cmsUser('administrator');

    expect(fn () => app(SiteExporter::class)->export($administrator))->toThrow(AuthorizationException::class)
        ->and(fn () => app(SiteImporter::class)->import($administrator, 'x.zip'))->toThrow(AuthorizationException::class);
});

test('the command line exports and imports as a super admin', function () {
    app(TemplateInstaller::class)->install($this->admin, app(StarterTemplates::class)->get('blog'));
    $path = sys_get_temp_dir().'/cp-cli-'.uniqid().'.zip';
    $GLOBALS['portability_files'][] = $path;

    $this->artisan('cms:export', ['path' => $path, '--user' => cmsUser('administrator')->email])->assertFailed();
    $this->artisan('cms:export', ['path' => $path, '--user' => $this->admin->email])->assertSuccessful();
    $this->artisan('cms:export', ['path' => $path, '--user' => $this->admin->email])->expectsOutputToContain('already exists')->assertFailed();

    $this->artisan('cms:import', ['path' => $path, '--user' => $this->admin->email, '--dry-run' => true])
        ->expectsOutputToContain('Would add: 3 pages')
        ->expectsOutputToContain('/about → /about-2')
        ->assertSuccessful();
    expect(Page::query()->count())->toBe(3);

    $this->artisan('cms:import', ['path' => $path, '--user' => $this->admin->email, '--skip-existing' => true])->assertSuccessful();
    expect(Page::query()->count())->toBe(3);
});

test('comments travel with their posts, without email or IP addresses, and keep their threads', function () {
    $post = publishContent(Post::class, postInput(), $this->admin);
    $post->forceFill(['comments_enabled' => false])->save();
    $quiet = publishContent(Post::class, postInput(['title' => 'Open', 'slug' => 'open']), $this->admin);
    $top = Comment::query()->create(['post_id' => $post->id, 'author_name' => 'Ada', 'author_email' => 'ada@example.com', 'ip_address' => '203.0.113.9', 'body' => 'Great post', 'status' => CommentStatus::Approved]);
    $top->forceFill(['created_at' => now()->subDays(3)])->save();
    Comment::query()->create(['post_id' => $post->id, 'parent_id' => $top->id, 'author_name' => 'Bo', 'body' => 'Agreed', 'status' => CommentStatus::Pending]);
    Comment::query()->create(['post_id' => $post->id, 'author_name' => 'Spam', 'body' => 'Buy now', 'status' => CommentStatus::Spam]);
    Comment::query()->create(['post_id' => $quiet->id, 'author_name' => 'Gone', 'body' => 'Trashed', 'status' => CommentStatus::Approved])->delete();

    $path = exportSite();
    [, $content] = readArchive($path);

    expect($content['comments'])->toHaveCount(2)
        ->and(json_encode($content['comments']))->not->toContain('ada@example.com')->not->toContain('203.0.113.9')
        ->and(collect($content['posts'])->firstWhere('id', $post->id)['comments_enabled'])->toBeFalse();

    wipeWebsite();
    $report = importSite($path);

    expect($report['ok'])->toBeTrue()->and($report['created']['comments'])->toBe(2);

    $imported = Post::query()->where('published_slug', 'first-post')->sole();
    $comments = Comment::query()->where('post_id', $imported->id)->orderBy('id')->get();

    expect($imported->comments_enabled)->toBeFalse()
        ->and($comments)->toHaveCount(2)
        ->and($comments[0]->author_name)->toBe('Ada')
        ->and($comments[0]->author_email)->toBeNull()
        ->and($comments[0]->isApproved())->toBeTrue()
        ->and($comments[0]->created_at->isSameDay(now()->subDays(3)))->toBeTrue()
        ->and($comments[1]->parent_id)->toBe($comments[0]->id)
        ->and($comments[1]->status)->toBe(CommentStatus::Pending);
});

test('comments on a post left out of an import are skipped', function () {
    $post = publishContent(Post::class, postInput(), $this->admin);
    Comment::query()->create(['post_id' => $post->id, 'author_name' => 'Ada', 'body' => 'Hello', 'status' => CommentStatus::Approved]);
    $path = exportSite();

    // The address is taken here, and the import keeps the existing post.
    $report = importSite($path, ['conflicts' => SiteImporter::SKIP]);

    expect($report['ok'])->toBeTrue()
        ->and($report['created']['comments'])->toBe(0)
        ->and(Comment::query()->count())->toBe(1);
});
