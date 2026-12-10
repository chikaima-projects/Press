<?php

namespace App\Services\Portability;

use App\Enums\CommentStatus;
use App\Models\Category;
use App\Models\Comment;
use App\Models\ContentVersion;
use App\Models\Form;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\ReusableSection;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\ThemePreset;
use App\Models\User;
use App\Models\VersionedModel;
use App\Services\Audit\AuditLogger;
use App\Services\Content\ContentDraftService;
use App\Services\Design\SiteDesignService;
use App\Services\Updates\UpdateManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Writes the website's content to an export archive (see ExportFormat).
 */
final class SiteExporter
{
    public function __construct(
        private readonly ContentDraftService $drafts,
        private readonly SiteDesignService $design,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Build the archive and return its path. The caller sends or moves it,
     * then deletes it.
     */
    public function export(User $actor, bool $withMedia = true): string
    {
        Gate::forUser($actor)->authorize('modify', Setting::class);

        $content = $this->content($withMedia);
        $path = tempnam(sys_get_temp_dir(), 'cp-export-');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The export archive could not be created.');
        }

        $zip->addFromString(ExportFormat::MANIFEST, $this->json([
            'format' => ExportFormat::FORMAT,
            'version' => ExportFormat::VERSION,
            'exported_at' => now()->toIso8601String(),
            'application' => 'Press by C',
            'application_version' => app(UpdateManager::class)->currentVersion(),
            'site_name' => Setting::getValue('site.name'),
            'media_files' => $withMedia,
            'counts' => array_map('count', array_filter($content, fn ($value) => is_array($value) && array_is_list($value))),
        ]));
        $zip->addFromString(ExportFormat::CONTENT, $this->json($content));

        if ($withMedia) {
            foreach (Media::query()->orderBy('id')->cursor() as $media) {
                $disk = Storage::disk($media->disk);

                if ($disk->exists($media->path)) {
                    $zip->addFromString("media/{$media->id}.{$media->extension}", (string) $disk->get($media->path));
                }
            }
        }

        $zip->close();

        $this->audit->record('site.exported', $actor, null, ['media_files' => $withMedia]);

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    public function content(bool $withMedia = true): array
    {
        return [
            'settings' => $this->settings(),
            'categories' => Category::query()->orderBy('id')->get()->map(fn (Category $c) => $c->only(['id', 'name', 'slug', 'description', 'seo']))->all(),
            'tags' => Tag::query()->orderBy('id')->get()->map(fn (Tag $t) => $t->only(['id', 'name', 'slug', 'description', 'seo']))->all(),
            'media' => Media::query()->orderBy('id')->get()->map(fn (Media $m) => [
                'id' => $m->id,
                'filename' => $m->filename,
                'mime_type' => $m->mime_type,
                'extension' => $m->extension,
                'alt_text' => $m->alt_text,
                'caption' => $m->caption,
                'visibility' => $m->visibility->value,
                'checksum' => $m->checksum,
                'file' => $withMedia ? "media/{$m->id}.{$m->extension}" : null,
            ])->all(),
            'forms' => Form::query()->orderBy('id')->get()->map(fn (Form $f) => ['id' => $f->id, ...$f->only(ExportFormat::FORM_FIELDS)])->all(),
            'sections' => ReusableSection::query()->with(['draftVersion', 'publishedVersion'])->orderBy('id')->get()->map(fn (ReusableSection $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'description' => $s->description,
                ...$this->versions($s->publishedVersion, $s->draftVersion, fn (array $snapshot) => $snapshot['blocks'] ?? []),
            ])->all(),
            'posts' => $this->items(Post::class),
            'comments' => $this->comments(),
            'pages' => $this->items(Page::class),
            'theme_presets' => ThemePreset::query()->orderBy('id')->get()->map(fn (ThemePreset $p) => $p->only(['name', 'theme']))->all(),
            'design' => [
                'published' => $this->design->state()->publishedVersion?->data,
                'draft' => $this->design->state()->draftVersion?->data,
            ],
        ];
    }

    /**
     * @param  class-string<VersionedModel>  $class
     * @return list<array<string, mixed>>
     */
    private function items(string $class): array
    {
        return $class::query()->with(['draftVersion', 'publishedVersion'])->orderBy('id')->get()
            ->map(fn (VersionedModel $item) => [
                'id' => $item->getKey(),
                'archived' => $item->archived_at !== null,
                ...($item instanceof Post ? ['comments_enabled' => $item->comments_enabled] : []),
                ...$this->versions($item->publishedVersion, $item->draftVersion, fn (array $snapshot) => $this->drafts->inputFromSnapshot($snapshot)),
            ])
            ->values()
            ->all();
    }

    /**
     * Approved and waiting comments on the exported posts: who wrote them (by
     * name), what they said, and when. Email addresses, IP addresses, browsers
     * and accounts stay behind, as do spam and trashed comments.
     *
     * @return list<array<string, mixed>>
     */
    private function comments(): array
    {
        return Comment::query()
            ->whereIn('status', [CommentStatus::Approved, CommentStatus::Pending])
            ->whereIn('post_id', Post::query()->select('id'))
            ->orderBy('id')
            ->get()
            ->map(fn (Comment $comment) => [
                'id' => $comment->id,
                'post_id' => $comment->post_id,
                'parent_id' => $comment->parent_id,
                'author_name' => $comment->author_name,
                'body' => $comment->body,
                'status' => $comment->status->value,
                'created_at' => $comment->created_at->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * The live version, and the draft only when it differs from it.
     *
     * @param  callable(array<string, mixed>): mixed  $shape
     * @return array{published: mixed, draft: mixed}
     */
    private function versions(?ContentVersion $published, ?ContentVersion $draft, callable $shape): array
    {
        return [
            'published' => $published === null ? null : $shape($published->content),
            'draft' => $draft === null || $draft->is($published) ? null : $shape($draft->content),
        ];
    }

    /**
     * @return array<string, array{value: string, type: string}>
     */
    private function settings(): array
    {
        return Setting::query()->whereIn('key', ExportFormat::SETTINGS)->orderBy('key')->get()
            ->mapWithKeys(fn (Setting $setting) => [$setting->key => ['value' => (string) $setting->value, 'type' => (string) $setting->type]])
            ->all();
    }

    private function json(mixed $value): string
    {
        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
