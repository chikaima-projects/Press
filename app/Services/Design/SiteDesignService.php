<?php

namespace App\Services\Design;

use App\Models\DesignVersion;
use App\Models\SiteDesign;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Content\Exceptions\ContentConflictException;
use App\Services\Website\PublicCache;
use App\Support\JsonDocument;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Drafts, publishes and restores the website design. Every save is a new
 * immutable version; the live site only changes on publish(), when theme,
 * header, footer and menus go live together.
 */
class SiteDesignService
{
    public const CACHE_KEY = 'site-design:published';

    public function __construct(private readonly AuditLogger $audit) {}

    public function state(): SiteDesign
    {
        return SiteDesign::query()->with(['draftVersion', 'publishedVersion'])->first()
            ?? SiteDesign::query()->create(['lock_version' => 0])->load(['draftVersion', 'publishedVersion']);
    }

    /**
     * The design being edited: the draft, else the live design, else defaults.
     *
     * @return array<string, mixed>
     */
    public function draft(): array
    {
        $state = $this->state();
        $version = $state->draftVersion ?? $state->publishedVersion;

        return DesignDocument::hydrate($version->data ?? DesignDocument::defaults());
    }

    /**
     * The live design. Cached until the next publication, and filled in on
     * every read so options added by an update work with a cached copy.
     *
     * @return array<string, mixed>
     */
    public function published(): array
    {
        $data = Cache::memo()->rememberForever(self::CACHE_KEY, function (): array {
            $version = SiteDesign::query()->first()?->publishedVersion;

            return $version->data ?? DesignDocument::defaults();
        });

        return DesignDocument::hydrate($data);
    }

    /**
     * The design this request shows: a draft under preview, else the live one.
     *
     * @return array<string, mixed>
     */
    public function forRequest(): array
    {
        $preview = request()->attributes->get('design.preview');

        return is_array($preview) ? $preview : $this->published();
    }

    /**
     * CSS variables for the design this request shows. Empty when the design
     * tables do not exist yet (fresh installs before migrating).
     */
    public function css(): string
    {
        try {
            return app(ThemeCss::class)->render($this->forRequest()['theme']);
        } catch (QueryException) {
            return '';
        }
    }

    /**
     * The custom CSS for the website (as this request shows it, so previews
     * include draft CSS) or for the admin panel (always the published CSS).
     */
    public function customCss(string $area): string
    {
        try {
            $design = $area === 'admin' ? $this->published() : $this->forRequest();
        } catch (QueryException) {
            return '';
        }

        $css = $design['custom_css'][$area] ?? null;

        // Stored CSS was checked when saved; check again so nothing unsafe is ever printed.
        return is_string($css) && CustomCss::error($css) === null ? $css : '';
    }

    /**
     * Primary colour and font of the live theme, for the admin panel and the
     * member area. Falls back to the defaults before the tables exist.
     *
     * @return array{primary: string, font: string}
     */
    public function brand(): array
    {
        try {
            $theme = $this->published()['theme'];
        } catch (\Throwable) {
            $theme = ThemePresets::get(ThemePresets::DEFAULT);
        }

        $primary = $theme['colors']['light']['primary'] ?? null;

        return [
            'primary' => Contrast::isHex($primary) ? $primary : '#7c3aed',
            'font' => ThemeOptions::familyName($theme['typography']['body_font'] ?? '') ?? 'Instrument Sans Variable',
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveDraft(User $actor, array $input, int $lockVersion, string $changeType = 'edited', ?DesignVersion $restoredFrom = null): SiteDesign
    {
        $data = $this->validated($actor, $input);

        $state = DB::transaction(function () use ($actor, $data, $lockVersion, $changeType, $restoredFrom): SiteDesign {
            $state = $this->lockedState($lockVersion);
            $current = $state->draftVersion ?? $state->publishedVersion;

            if ($current !== null && JsonDocument::same($current->data, $data) && $restoredFrom === null) {
                return $state;
            }

            $version = DesignVersion::query()->create([
                'version_number' => ((int) DesignVersion::query()->max('version_number')) + 1,
                'data' => $data,
                'change_type' => $changeType,
                'created_by' => $actor->getKey(),
                'restored_from_id' => $restoredFrom?->getKey(),
            ]);

            $state->forceFill(['draft_version_id' => $version->getKey(), 'lock_version' => $state->lock_version + 1])->save();

            $this->audit->record('design.'.$changeType, $actor, $state, ['version' => $version->version_number]);

            return $state;
        });

        $this->prune();

        return $state->fresh(['draftVersion', 'publishedVersion']) ?? $state;
    }

    /**
     * The form input as a valid design document, as this person may save it.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validated(User $actor, array $input): array
    {
        // Only super admins change the admin panel's CSS; anyone else keeps what is there.
        if (! $actor->isSuperAdmin()) {
            $input['custom_css'] = [
                ...(is_array($input['custom_css'] ?? null) ? $input['custom_css'] : []),
                'admin' => $this->draft()['custom_css']['admin'] ?? null,
            ];
        }

        return DesignDocument::validate($input);
    }

    /**
     * Put the draft live. With nothing saved yet, the defaults go live.
     */
    public function publish(User $actor, int $lockVersion): SiteDesign
    {
        if ($this->state()->draftVersion === null && $this->state()->publishedVersion === null) {
            $this->saveDraft($actor, DesignDocument::defaults(), $lockVersion, 'created');
            $lockVersion = $this->state()->lock_version;
        }

        $state = DB::transaction(function () use ($actor, $lockVersion): SiteDesign {
            $state = $this->lockedState($lockVersion);
            $version = $state->draftVersion;

            if ($version === null || ! $state->hasUnpublishedChanges()) {
                return $state;
            }

            if ($version->published_at === null) {
                $version->published_at = now();
                $version->save();
            }

            $state->forceFill([
                'published_version_id' => $version->getKey(),
                'published_by' => $actor->getKey(),
                'published_at' => now(),
                'lock_version' => $state->lock_version + 1,
            ])->save();

            $this->audit->record('design.published', $actor, $state, ['version' => $version->version_number]);

            return $state;
        });

        Cache::memo()->forget(self::CACHE_KEY);
        app(PublicCache::class)->flush();

        return $state->fresh(['draftVersion', 'publishedVersion']) ?? $state;
    }

    /**
     * Make an older version the draft again (as a new version).
     */
    public function restore(User $actor, DesignVersion $version, int $lockVersion): SiteDesign
    {
        return $this->saveDraft($actor, DesignDocument::hydrate($version->data), $lockVersion, 'restored', $version);
    }

    /**
     * Throw the draft away, going back to the live design.
     */
    public function discardDraft(User $actor, int $lockVersion): SiteDesign
    {
        return DB::transaction(function () use ($actor, $lockVersion): SiteDesign {
            $state = $this->lockedState($lockVersion);

            if ($state->published_version_id !== null && $state->hasUnpublishedChanges()) {
                $state->forceFill(['draft_version_id' => $state->published_version_id, 'lock_version' => $state->lock_version + 1])->save();
                $this->audit->record('design.discarded', $actor, $state);
            }

            return $state->fresh(['draftVersion', 'publishedVersion']) ?? $state;
        });
    }

    /**
     * Keep the newest versions plus the draft and live ones.
     */
    public function prune(): int
    {
        $keep = max(1, (int) config('cms.revisions.design_keep', 10));
        $state = SiteDesign::query()->first();

        $protected = array_filter([$state?->draft_version_id, $state?->published_version_id]);
        $newest = DesignVersion::query()->orderByDesc('version_number')->limit($keep)->pluck('id')->all();

        $old = DesignVersion::query()->whereNotIn('id', [...$protected, ...$newest])->pluck('id');

        if ($old->isEmpty()) {
            return 0;
        }

        DesignVersion::query()->whereIn('restored_from_id', $old)->update(['restored_from_id' => null]);

        return DesignVersion::query()->whereIn('id', $old)->delete();
    }

    private function lockedState(int $lockVersion): SiteDesign
    {
        $this->state();
        $state = SiteDesign::query()->lockForUpdate()->firstOrFail();

        if ($state->lock_version !== $lockVersion) {
            throw new ContentConflictException('The website design was changed by someone else since you opened it. Reload the page to see the latest version.');
        }

        return $state->load(['draftVersion', 'publishedVersion']);
    }
}
