<?php

namespace App\Services\Portability;

use App\Enums\CommentStatus;
use App\Enums\ContentVisibility;
use App\Enums\MediaVisibility;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Form;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\ThemePreset;
use App\Models\User;
use App\Models\VersionedModel;
use App\Services\Analytics\AnalyticsIntegrations;
use App\Services\Audit\AuditLogger;
use App\Services\Comments\Comments;
use App\Services\Content\ContentDraftService;
use App\Services\Content\ContentPublisher;
use App\Services\Content\ReusableSections;
use App\Services\Design\DesignDocument;
use App\Services\Design\SiteDesignService;
use App\Services\Design\ThemePresetLibrary;
use App\Services\Design\ThemePresets;
use App\Services\Forms\FormFields;
use App\Services\Media\MediaUploader;
use App\Services\Website\PublicCache;
use App\Support\SiteLanguages;
use DateTimeZone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Imports an export archive into this website.
 *
 * Everything is added as new records with new IDs, and every reference in
 * the content (pictures, forms, categories, posts, sections, menu links)
 * is pointed at the new records. Existing content is never overwritten:
 * a taken address is renamed or skipped, categories and tags with the same
 * address are reused, and the design and settings are only replaced when
 * asked. All of it runs in one transaction. A dry run is the same import,
 * rolled back at the end, so its report is exactly what would happen.
 */
final class SiteImporter
{
    public const RENAME = 'rename';

    public const SKIP = 'skip';

    /** @var array<string, array<int, int>> Old ID => new ID, by kind. */
    private array $map = [];

    /** @var array<string, array<int, true>> IDs the export holds but that are not imported yet. */
    private array $pending = [];

    /** @var array<int, int> Old post ID => new ID, for posts this import created (not ones it kept). */
    private array $createdPosts = [];

    /** @var array<string, mixed> */
    private array $report = [];

    private ?string $context = null;

    public function __construct(
        private readonly ContentDraftService $drafts,
        private readonly ContentPublisher $publisher,
        private readonly ReusableSections $sections,
        private readonly SiteDesignService $design,
        private readonly ThemePresetLibrary $presets,
        private readonly MediaUploader $uploader,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{dry_run?: bool, conflicts?: string, design?: bool, settings?: bool}  $options
     * @return array{ok: bool, dry_run: bool, created: array<string, int>, reused: array<string, int>, renamed: array<string, string>, skipped: list<string>, warnings: list<string>, errors: list<string>}
     *
     * @throws ImportException when the file is not a readable export
     */
    public function import(User $actor, string $path, array $options = []): array
    {
        Gate::forUser($actor)->authorize('modify', Setting::class);

        $options = [
            'dry_run' => (bool) ($options['dry_run'] ?? false),
            'conflicts' => ($options['conflicts'] ?? self::RENAME) === self::SKIP ? self::SKIP : self::RENAME,
            'design' => (bool) ($options['design'] ?? false),
            'settings' => (bool) ($options['settings'] ?? false),
        ];

        $archive = ExportArchive::open($path);
        $this->createdPosts = [];
        $this->map = ['media' => [], 'form' => [], 'category' => [], 'tag' => [], 'section' => [], 'post' => [], 'page' => []];
        $this->report = [
            'ok' => true, 'dry_run' => $options['dry_run'],
            'created' => ['pages' => 0, 'posts' => 0, 'sections' => 0, 'forms' => 0, 'media' => 0, 'categories' => 0, 'tags' => 0, 'theme_presets' => 0, 'comments' => 0],
            'reused' => ['media' => 0, 'categories' => 0, 'tags' => 0],
            'renamed' => [], 'skipped' => [], 'warnings' => [], 'errors' => [],
        ];

        /** @var list<Media> $stored */
        $stored = [];

        try {
            DB::transaction(function () use ($actor, $archive, $options, &$stored): void {
                $this->run($actor, $archive, $options, $stored);

                if ($this->report['errors'] !== [] || $options['dry_run']) {
                    throw new ImportRolledBack;
                }
            });
        } catch (ImportRolledBack) {
            $this->deleteFiles($stored);
        } catch (Throwable $e) {
            $this->deleteFiles($stored);

            throw $e;
        } finally {
            $archive->close();
        }

        $this->report['ok'] = $this->report['errors'] === [];

        if ($this->report['ok'] && ! $options['dry_run']) {
            app(PublicCache::class)->flush();
            $this->audit->record('site.imported', $actor, null, [
                'created' => array_filter($this->report['created']),
                'skipped' => count($this->report['skipped']),
                'design' => $options['design'],
                'settings' => $options['settings'],
            ]);
        }

        return $this->report;
    }

    /**
     * @param  array{dry_run: bool, conflicts: string, design: bool, settings: bool}  $options
     * @param  list<Media>  $stored
     */
    private function run(User $actor, ExportArchive $archive, array $options, array &$stored): void
    {
        $content = $archive->content;

        foreach (['sections' => 'section', 'posts' => 'post', 'pages' => 'page'] as $group => $kind) {
            foreach ($content[$group] as $item) {
                $this->pending[$kind][$item['id']] = true;
            }
        }

        $this->importMedia($actor, $archive, $content['media'], $stored);
        $this->importTerms(Category::class, 'category', 'categories', $content['categories']);
        $this->importTerms(Tag::class, 'tag', 'tags', $content['tags']);
        $this->importForms($actor, $content['forms']);
        $this->importPresets($actor, $content['theme_presets']);

        // Content may refer to content that comes later (a section listing
        // posts, a post holding a section). Those items are created first
        // with what can be resolved and completed once everything exists.
        $later = [];
        $this->importSections($actor, $content['sections'], $later);
        $slugs = $this->settleSlugs($content, $options['conflicts']);

        foreach (['posts' => Post::class, 'pages' => Page::class] as $group => $class) {
            foreach ($content[$group] as $item) {
                $this->importItem($actor, $class, $group, $item, $slugs, $later);
            }
        }

        foreach ($later as $finish) {
            $finish();
        }

        $this->importComments($content['comments'] ?? []);

        if ($this->report['renamed'] !== []) {
            $this->context = null;
            $this->warn('Some pages or posts got new addresses. Links typed as addresses in buttons and text still point to the old ones; menus were updated.');
        }

        if ($options['design']) {
            $this->importDesign($actor, $content['design']);
        }

        if ($options['settings']) {
            $this->importSettings($content['settings']);
        }
    }

    // ---------------------------------------------------------------------
    // Records
    // ---------------------------------------------------------------------

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<Media>  $stored
     */
    private function importMedia(User $actor, ExportArchive $archive, array $items, array &$stored): void
    {
        foreach ($items as $item) {
            $this->context = 'Media “'.$item['filename'].'”';

            // The same file already in this library is reused, not copied.
            $existing = ($item['checksum'] ?? null) === null ? null : Media::query()->where('checksum', $item['checksum'])->value('id');

            if ($existing !== null) {
                $this->map['media'][$item['id']] = (int) $existing;
                $this->report['reused']['media']++;

                continue;
            }

            $contents = ($item['file'] ?? null) === null ? null : $archive->file($item['file']);

            if ($contents === null) {
                $this->warn('The file is not in the export, so content using it loses this picture or file.');

                continue;
            }

            $temp = tempnam(sys_get_temp_dir(), 'cp-import-');
            file_put_contents($temp, $contents);

            try {
                $media = $this->uploader->upload(
                    $actor,
                    new UploadedFile($temp, $item['filename'], null, null, true),
                    MediaVisibility::from($item['visibility']),
                    $item['alt_text'] ?? null,
                    $item['caption'] ?? null,
                );
                $stored[] = $media;
                $this->map['media'][$item['id']] = $media->getKey();
                $this->report['created']['media']++;
            } catch (ValidationException $e) {
                $this->warn('It was not imported: '.$e->validator->errors()->first().' Content using it loses this picture or file.');
            } finally {
                @unlink($temp);
            }
        }
    }

    /**
     * @param  class-string<Category|Tag>  $class
     * @param  list<array<string, mixed>>  $items
     */
    private function importTerms(string $class, string $kind, string $group, array $items): void
    {
        foreach ($items as $item) {
            $existing = $class::query()->where('slug', $item['slug'])->first();

            if ($existing !== null) {
                $this->map[$kind][$item['id']] = $existing->getKey();
                $this->report['reused'][$group]++;

                continue;
            }

            $term = $class::query()->create([
                'name' => $item['name'],
                'slug' => $item['slug'],
                'description' => $item['description'] ?? null,
                'seo' => $this->cleanSeo($item['seo'] ?? null),
            ]);
            $this->map[$kind][$item['id']] = $term->getKey();
            $this->report['created'][$group]++;
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function importForms(User $actor, array $items): void
    {
        foreach ($items as $item) {
            $this->context = 'Form “'.$item['name'].'”';

            $this->attempt(function () use ($actor, $item): void {
                $form = new Form([
                    'name' => $item['name'],
                    'kind' => $item['kind'],
                    'fields' => FormFields::validate($item['fields'], $item['kind']),
                    'submit_label' => $item['submit_label'] ?? null,
                    'success_message' => $item['success_message'] ?? null,
                    'is_enabled' => (bool) ($item['is_enabled'] ?? true),
                    'use_captcha' => (bool) ($item['use_captcha'] ?? false),
                    'retention_days' => $item['retention_days'] ?? null,
                    // Notification addresses never travel with an export.
                    'notify_emails' => [$actor->email],
                ]);
                $form->forceFill(['created_by' => $actor->getKey()])->save();
                $this->map['form'][$item['id']] = $form->getKey();
                $this->report['created']['forms']++;
            });
        }
    }

    /**
     * @param  list<array{name: string, theme: array<string, mixed>}>  $items
     */
    private function importPresets(User $actor, array $items): void
    {
        $taken = array_map('strtolower', [...ThemePresets::names(), ...ThemePreset::query()->pluck('name')->all()]);

        foreach ($items as $item) {
            if (in_array(strtolower($item['name']), $taken, true)) {
                continue;
            }

            $this->context = 'Theme preset “'.$item['name'].'”';
            $this->attempt(function () use ($actor, $item): void {
                $this->presets->save($actor, $item['name'], $item['theme']);
                $this->report['created']['theme_presets']++;
            });
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<callable(): void>  $later
     */
    private function importSections(User $actor, array $items, array &$later): void
    {
        $created = [];

        // Every section exists before any is filled, so sections can hold each other.
        foreach ($items as $item) {
            $this->context = 'Reusable section “'.$item['name'].'”';
            $this->attempt(function () use ($actor, $item, &$created): void {
                $section = $this->sections->create($actor, $item['name'], [], $item['description'] ?? null);
                $this->map['section'][$item['id']] = $section->getKey();
                unset($this->pending['section'][$item['id']]);
                $created[] = [$section, $item];
                $this->report['created']['sections']++;
            });
        }

        // Filled once posts exist too, since a section may list posts.
        $later[] = function () use ($actor, &$created): void {
            foreach ($created as [$section, $item]) {
                $this->context = 'Reusable section “'.$item['name'].'”';
                $this->attempt(function () use ($actor, $section, $item): void {
                    $section = $section->fresh() ?? $section;

                    if (($item['published'] ?? null) !== null) {
                        $section = $this->sections->saveDraft($actor, $section, $item['name'], $this->references($item['published']), $section->lock_version, $item['description'] ?? null);
                        $section = $this->sections->publish($actor, $section, $section->lock_version);
                    }

                    if (($item['draft'] ?? null) !== null) {
                        $this->sections->saveDraft($actor, $section, $item['name'], $this->references($item['draft']), $section->lock_version, $item['description'] ?? null);
                    }
                });
            }
        };
    }

    /**
     * Decide every page's and post's address before creating any, so the
     * report is complete and links can be checked.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, array<int, string|null>> kind => old ID => new slug (null: skipped)
     */
    private function settleSlugs(array $content, string $conflicts): array
    {
        $slugs = ['post' => [], 'page' => []];

        foreach (['posts' => Post::class, 'pages' => Page::class] as $group => $class) {
            $kind = $group === 'posts' ? 'post' : 'page';
            $used = [];

            foreach ($content[$group] as $item) {
                $snapshot = $item['published'] ?? $item['draft'] ?? null;
                $slug = $snapshot['slug'];

                if ($this->slugTaken($class, $slug) || isset($used[$slug])) {
                    if ($conflicts === self::SKIP) {
                        $slugs[$kind][$item['id']] = null;
                        $this->report['skipped'][] = ($kind === 'page' ? 'Page' : 'Post').' “'.$snapshot['title'].'” (/'.$slug.')';
                        $existing = $class::query()->where(fn ($q) => $q->where('published_slug', $slug)->orWhere('draft_slug', $slug))->value('id');

                        if ($existing !== null) {
                            $this->map[$kind][$item['id']] = (int) $existing;
                        }

                        unset($this->pending[$kind][$item['id']]);

                        continue;
                    }

                    $free = $this->freeSlug($class, $slug, $used);
                    $this->report['renamed'][($kind === 'post' ? '/blog/' : '/').$slug] = ($kind === 'post' ? '/blog/' : '/').$free;
                    $slug = $free;
                }

                $used[$slug] = true;
                $slugs[$kind][$item['id']] = $slug;
            }
        }

        return $slugs;
    }

    /**
     * @param  class-string<VersionedModel>  $class
     * @param  array<string, mixed>  $item
     * @param  array<string, array<int, string|null>>  $slugs
     * @param  list<callable(): void>  $later
     */
    private function importItem(User $actor, string $class, string $group, array $item, array $slugs, array &$later): void
    {
        $kind = $group === 'posts' ? 'post' : 'page';
        $slug = $slugs[$kind][$item['id']] ?? null;

        if ($slug === null) {
            return;
        }

        $snapshot = $item['published'] ?? $item['draft'] ?? null;
        $label = ($kind === 'page' ? 'Page' : 'Post').' “'.$snapshot['title'].'”';
        $this->context = $label;

        $prepare = function (array $snapshot) use ($actor, $slug, $kind): array {
            $input = [...$this->references($snapshot), 'slug' => $slug];

            if ($kind === 'post') {
                $input['author_id'] = $actor->getKey();
            }

            // Passwords never travel with an export.
            if (($input['visibility'] ?? null) === ContentVisibility::Password->value) {
                $input['visibility'] = ContentVisibility::Private->value;
                $this->warn('It was password-protected and is now private. Set a new password to share it again.');
            }

            return $input;
        };

        $needsLater = $this->hasPendingReferences($item['published'] ?? null) || $this->hasPendingReferences($item['draft'] ?? null);

        $this->attempt(function () use ($actor, $class, $item, $snapshot, $prepare, $needsLater, $kind, $label, &$later): void {
            $first = $prepare($snapshot);

            if ($needsLater) {
                $first['blocks'] = [];
            }

            $content = $this->drafts->create($actor, $class, $first, 'Imported');
            $this->map[$kind][$item['id']] = $content->getKey();

            if ($content instanceof Post) {
                $this->createdPosts[$item['id']] = $content->getKey();

                if (array_key_exists('comments_enabled', $item)) {
                    $content->forceFill(['comments_enabled' => (bool) $item['comments_enabled']])->saveQuietly();
                }
            }
            unset($this->pending[$kind][$item['id']]);
            $this->report['created'][$kind === 'page' ? 'pages' : 'posts']++;

            $finish = function () use ($actor, $content, $item, $prepare, $needsLater): void {
                $content = $content->fresh() ?? $content;

                if ($needsLater) {
                    $this->drafts->saveDraft($actor, $content, $prepare($item['published'] ?? $item['draft'] ?? null), $content->lock_version, 'Imported');
                    $content = $content->fresh() ?? $content;
                }

                if (($item['published'] ?? null) !== null) {
                    $this->publisher->publish($actor, $content);
                    $content = $content->fresh() ?? $content;

                    if (($item['draft'] ?? null) !== null) {
                        $this->drafts->saveDraft($actor, $content, $prepare($item['draft']), $content->lock_version, 'Imported draft');
                        $content = $content->fresh() ?? $content;
                    }
                }

                if ($item['archived'] ?? false) {
                    $this->publisher->archive($actor, $content);
                }
            };

            if ($needsLater) {
                $later[] = function () use ($finish, $label): void {
                    $this->context = $label;
                    $this->attempt($finish);
                };
            } else {
                $finish();
            }
        });
    }

    /**
     * Comments on the imported posts, in their threads. Comments on posts
     * that were left out or kept as they were are skipped; a reply whose
     * comment did not come along becomes a comment of its own.
     *
     * @param  list<array<string, mixed>>  $items
     */
    private function importComments(array $items): void
    {
        $this->context = null;
        $comments = app(Comments::class);
        $map = [];

        foreach ($items as $item) {
            // Only posts this import created: a kept post already has its own comments.
            $postId = $this->createdPosts[$item['post_id']] ?? null;

            if ($postId === null) {
                continue;
            }

            $this->attempt(function () use ($item, $postId, $comments, &$map): void {
                $parent = $map[$item['parent_id'] ?? 0] ?? null;
                $created = isset($item['created_at']) ? Carbon::parse((string) $item['created_at']) : now();
                $status = CommentStatus::from((string) $item['status']);

                $comment = new Comment;
                $comment->forceFill([
                    'post_id' => $postId,
                    'parent_id' => $parent,
                    'author_name' => Str::limit(trim((string) $item['author_name']), 80, ''),
                    'body' => $comments->clean((string) $item['body']),
                    'status' => $status,
                    'approved_at' => $status === CommentStatus::Approved ? $created : null,
                    'created_at' => $created,
                    'updated_at' => $created,
                ])->save();

                $map[$item['id']] = $comment->getKey();
                $this->report['created']['comments']++;
            });
        }
    }

    /**
     * @param  array<string, mixed>  $design
     */
    private function importDesign(User $actor, array $design): void
    {
        $this->context = 'Design';

        $this->attempt(function () use ($actor, $design): void {
            // Custom CSS is the site owner's own work (and the admin part is
            // shown to every member of staff), so an import never replaces it.
            $css = $this->design->draft()['custom_css'];
            $ignoredCss = false;

            foreach (['published', 'draft'] as $which) {
                if (! is_array($design[$which] ?? null)) {
                    continue;
                }

                $document = DesignDocument::hydrate($design[$which]);
                $ignoredCss = $ignoredCss || $document['custom_css'] != $css;
                $document['custom_css'] = $css;

                foreach ($document['menus'] as $m => $menu) {
                    $document['menus'][$m]['items'] = $this->menuItems($menu['items']);
                }

                $this->design->saveDraft($actor, $document, $this->design->state()->lock_version, 'imported');

                if ($which === 'published') {
                    $this->design->publish($actor, $this->design->state()->lock_version);
                }
            }

            if ($ignoredCss) {
                $this->warn('Custom CSS in the file was not imported: this site keeps its own.');
            }
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function menuItems(array $items): array
    {
        $kinds = ['page' => 'page', 'post' => 'post', 'category' => 'category', 'anchor' => 'page'];
        $result = [];

        foreach ($items as $item) {
            $kind = $kinds[$item['type']] ?? null;

            if ($kind !== null && $item['target'] !== null) {
                $item['target'] = $this->map[$kind][$item['target']] ?? null;

                if ($item['target'] === null && $item['type'] !== 'anchor') {
                    $this->warn('The menu link “'.($item['label'] ?? $item['type']).'” was left out: what it pointed to was not imported.');

                    continue;
                }
            }

            if (isset($item['children'])) {
                $item['children'] = $this->menuItems($item['children']);
            }

            $result[] = $item;
        }

        return $result;
    }

    /**
     * Only whitelisted settings are imported, and each is checked against
     * its own rule here: the type and value in the file are never trusted
     * as they are.
     *
     * @param  array<string, array{value: string|null, type: string}>  $settings
     */
    private function importSettings(array $settings): void
    {
        $this->context = 'Settings';

        foreach ($settings as $key => $setting) {
            if (! in_array($key, ExportFormat::SETTINGS, true)) {
                continue;
            }

            $value = trim((string) ($setting['value'] ?? ''));
            $type = in_array($key, ExportFormat::BOOLEAN_SETTINGS, true) ? 'boolean' : 'string';

            if (in_array($key, ExportFormat::PAGE_SETTINGS, true)) {
                $value = $value === '' ? '' : (string) ($this->map['page'][(int) $value] ?? '');

                if ($value === '' && filled($setting['value'])) {
                    $this->warn("{$key} was not imported: its page was not imported.");

                    continue;
                }
            } elseif (! $this->validSetting($key, $value)) {
                $this->warn("{$key} was not imported: its value is not one this site accepts.");

                continue;
            }

            if ($key === AnalyticsIntegrations::CONSENT_REQUIRED && $value === 'false'
                && Setting::getBooleanValue($key, true)) {
                $this->warn('This import turns off the request for consent before analytics load. Check Site Settings › Privacy.');
            }

            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'type' => $type, 'group' => Str::before($key, '.')],
            );
        }
    }

    private function validSetting(string $key, string $value): bool
    {
        return match (true) {
            in_array($key, ExportFormat::BOOLEAN_SETTINGS, true) => in_array($value, ['true', 'false'], true),
            $key === 'site.name' => $value !== '' && mb_strlen($value) <= 255,
            $key === 'site.description' => mb_strlen($value) <= 255,
            $key === 'site.timezone' => in_array($value, DateTimeZone::listIdentifiers(), true),
            $key === 'site.language' => SiteLanguages::supports($value),
            $key === AnalyticsIntegrations::BANNER_TEXT => mb_strlen($value) <= 300,
            default => false,
        };
    }

    // ---------------------------------------------------------------------
    // References
    // ---------------------------------------------------------------------

    /**
     * Point every ID in imported content at the new records. A reference
     * to something not imported is dropped (and validation then says
     * whether the content still makes sense without it).
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function references(array $data): array
    {
        foreach ($data as $key => $value) {
            $kind = is_string($key) ? (ExportFormat::REFERENCE_KEYS[$key] ?? null) : null;

            if ($kind === 'plan') {
                // Plans belong to this server's billing setup; a table with none chosen shows all.
                $data[$key] = [];
            } elseif ($kind !== null && is_array($value)) {
                $data[$key] = array_values(array_filter(array_map(fn ($id) => is_int($id) ? ($this->map[$kind][$id] ?? null) : null, $value)));
            } elseif ($kind !== null && is_int($value)) {
                $data[$key] = $this->map[$kind][$value] ?? null;

                if ($data[$key] === null) {
                    $this->warn("A link to a {$kind} that was not imported was removed.");
                }
            } elseif (is_array($value)) {
                $data[$key] = $this->references($value);
            }
        }

        return $data;
    }

    /**
     * @param  array<array-key, mixed>|null  $data
     */
    private function hasPendingReferences(?array $data): bool
    {
        if ($data === null) {
            return false;
        }

        foreach ($data as $key => $value) {
            $kind = is_string($key) ? (ExportFormat::REFERENCE_KEYS[$key] ?? null) : null;

            if ($kind !== null && $kind !== 'plan') {
                foreach ((array) $value as $id) {
                    if (is_int($id) && isset($this->pending[$kind][$id])) {
                        return true;
                    }
                }
            } elseif (is_array($value) && $this->hasPendingReferences($value)) {
                return true;
            }
        }

        return false;
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    /**
     * Run one step, recording a validation failure against the item
     * instead of stopping, so one import reports every problem at once.
     */
    private function attempt(callable $step): void
    {
        try {
            DB::transaction(fn () => $step());
        } catch (ValidationException $e) {
            foreach (array_slice($e->validator->errors()->all(), 0, 3) as $message) {
                $this->report['errors'][] = ($this->context ?? 'Import').': '.$message;
            }
        } catch (\TypeError|\ValueError) {
            // Data of the wrong shape (hand-edited or damaged export).
            $this->report['errors'][] = ($this->context ?? 'Import').': the data is not in the expected format.';
        }
    }

    private function warn(string $message): void
    {
        $line = ($this->context ?? 'Import').': '.$message;

        if (! in_array($line, $this->report['warnings'], true) && count($this->report['warnings']) < 200) {
            $this->report['warnings'][] = $line;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function cleanSeo(mixed $seo): ?array
    {
        if (! is_array($seo)) {
            return null;
        }

        return array_filter(
            array_intersect_key($seo, array_flip(['title', 'description'])),
            fn ($value) => is_string($value) && mb_strlen($value) <= 500,
        );
    }

    /**
     * @param  class-string<VersionedModel>  $class
     */
    private function slugTaken(string $class, string $slug): bool
    {
        return $class::query()->withTrashed()
            ->where(fn ($q) => $q->where('draft_slug', $slug)->orWhere('published_slug', $slug))
            ->exists();
    }

    /**
     * @param  class-string<VersionedModel>  $class
     * @param  array<string, true>  $used
     */
    private function freeSlug(string $class, string $base, array $used): string
    {
        $suffix = 2;

        do {
            $slug = mb_substr($base, 0, 110)."-{$suffix}";
            $suffix++;
        } while ($this->slugTaken($class, $slug) || isset($used[$slug]));

        return $slug;
    }

    /**
     * @param  list<Media>  $stored
     */
    private function deleteFiles(array $stored): void
    {
        foreach ($stored as $media) {
            Storage::disk($media->disk)->delete($media->path);
        }
    }
}
