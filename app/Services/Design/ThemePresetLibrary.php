<?php

namespace App\Services\Design;

use App\Models\ThemePreset;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Built-in theme presets plus the ones administrators saved. A preset is
 * referred to by key: a built-in name ("clean") or "saved:{id}".
 */
class ThemePresetLibrary
{
    public const SAVED = 'saved:';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array<string, string> key => label
     */
    public function options(): array
    {
        $saved = ThemePreset::query()->orderBy('name')->pluck('name', 'id')
            ->mapWithKeys(fn (string $name, int $id) => [self::SAVED.$id => $name.' (saved)'])
            ->all();

        return ThemePresets::names() + $saved;
    }

    /**
     * @return array<string, string> key => name
     */
    public function savedOptions(): array
    {
        return ThemePreset::query()->orderBy('name')->pluck('name', 'id')
            ->mapWithKeys(fn (string $name, int $id) => [self::SAVED.$id => $name])
            ->all();
    }

    /**
     * Colours, typography and layout of a preset, or null if it is unknown.
     *
     * @return array{colors: array<string, mixed>, typography: array<string, mixed>, layout: array<string, mixed>}|null
     */
    public function theme(string $key): ?array
    {
        if (array_key_exists($key, ThemePresets::names())) {
            return ThemePresets::get($key);
        }

        $preset = $this->saved($key);

        return $preset === null ? null : $this->clean($preset->theme);
    }

    public function label(?string $key): ?string
    {
        return $key === null ? null : ($this->options()[$key] ?? null);
    }

    /**
     * Whether a theme still matches the preset it was based on.
     *
     * @param  array<string, mixed>  $theme
     */
    public function matches(array $theme): bool
    {
        $source = $this->theme((string) ($theme['preset'] ?? ''));

        return $source !== null && $this->clean($theme) === $this->clean($source);
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    public function save(User $actor, string $name, array $theme): ThemePreset
    {
        Gate::forUser($actor)->authorize(DesignPreview::ABILITY);

        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 60) {
            throw ValidationException::withMessages(['name' => 'Enter a name of at most 60 characters.']);
        }

        if (ThemePreset::query()->where('name', $name)->exists() || in_array(strtolower($name), array_map('strtolower', ThemePresets::names()), true)) {
            throw ValidationException::withMessages(['name' => 'A preset with this name already exists.']);
        }

        $preset = ThemePreset::query()->create([
            'name' => $name,
            'theme' => $this->clean(DesignDocument::validate(['theme' => $theme])['theme']),
            'created_by' => $actor->getKey(),
        ]);

        $this->audit->record('design.preset_saved', $actor, $preset, ['name' => $name]);

        return $preset;
    }

    public function duplicate(User $actor, string $key, string $name): ThemePreset
    {
        $theme = $this->theme($key) ?? throw ValidationException::withMessages(['source' => 'Choose a preset to copy.']);

        return $this->save($actor, $name, ['preset' => $key, ...$theme]);
    }

    public function delete(User $actor, string $key): void
    {
        Gate::forUser($actor)->authorize(DesignPreview::ABILITY);

        $preset = $this->saved($key) ?? throw ValidationException::withMessages(['preset' => 'Only saved presets can be deleted.']);

        $this->audit->record('design.preset_deleted', $actor, $preset, ['name' => $preset->name]);
        $preset->delete();
    }

    private function saved(string $key): ?ThemePreset
    {
        if (! str_starts_with($key, self::SAVED) || ! ctype_digit(substr($key, strlen(self::SAVED)))) {
            return null;
        }

        return ThemePreset::query()->find((int) substr($key, strlen(self::SAVED)));
    }

    /**
     * Only colours, typography and layout, in their stored form.
     *
     * @param  array<string, mixed>  $theme
     * @return array{colors: array<string, mixed>, typography: array<string, mixed>, layout: array<string, mixed>}
     */
    private function clean(array $theme): array
    {
        $hydrated = DesignDocument::hydrate(['theme' => $theme])['theme'];

        return ['colors' => $hydrated['colors'], 'typography' => $hydrated['typography'], 'layout' => $hydrated['layout']];
    }
}
