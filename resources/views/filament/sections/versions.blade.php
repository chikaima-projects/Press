@php
    /** @var \App\Models\ReusableSection $section */
    $section = $this->getRecord();
@endphp
<ul class="cp-design-list">
    @foreach ($this->versions() as $version)
        <li wire:key="section-version-{{ $version->id }}">
            <div class="min-w-0">
                <p class="cp-design-list-title">
                    Version {{ $version->version_number }}
                    @if ($section->published_version_id === $version->id)
                        <x-filament::badge color="success" size="sm">Live</x-filament::badge>
                    @endif
                    @if ($section->draft_version_id === $version->id && $section->hasUnpublishedChanges())
                        <x-filament::badge color="warning" size="sm">Draft</x-filament::badge>
                    @endif
                </p>
                <p class="cp-design-list-meta">
                    {{ $version->creator?->name ?? 'someone' }} · {{ $version->created_at?->diffForHumans() }}
                </p>
            </div>
            @if ($section->draft_version_id !== $version->id)
                <x-filament::button
                    size="sm"
                    color="gray"
                    icon="heroicon-m-arrow-uturn-left"
                    wire:click="restoreVersion({{ $version->id }})"
                    wire:confirm="Restore version {{ $version->version_number }} as the draft? Unsaved changes in the form are lost."
                >
                    Restore
                </x-filament::button>
            @endif
        </li>
    @endforeach
</ul>
