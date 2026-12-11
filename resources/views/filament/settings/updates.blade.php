@php
    /** @var \App\Livewire\Admin\UpdatesPanel $this */
    $release = $this->release();
    $active = $this->activeUpdate();
    $available = $this->updateAvailable();
    $checks = $this->checks();
    $failedChecks = collect($checks)->where('ok', false)->count();
    $notes = $this->releaseNotes();
    $history = $this->history();
    $changes = $active ? [] : $this->reviewChanges();
    $clashes = collect($changes)->where('incoming', true)->count();
    $statusColor = fn (string $status) => match ($status) {
        'succeeded' => 'success',
        'failed' => 'danger',
        default => 'warning',
    };
@endphp

<div class="cp-updates" data-cp-accordion @if ($active) wire:poll.2s @endif>
    <div class="cp-updates-bar">
        <p>Update the website to a new release from GitHub.</p>
        <div class="flex items-center gap-2">
            {{ $this->checkAction }}
            @if ($this->updateAction->isVisible())
                {{ $this->updateAction }}
            @endif
        </div>
    </div>

    <div class="cp-updates-tiles">
        <div class="cp-updates-tile" data-tone="slate">
            <x-filament::icon icon="heroicon-o-server-stack" class="cp-updates-tile-icon" />
            <div class="min-w-0">
                <p class="cp-updates-tile-label">Installed</p>
                <p class="cp-updates-tile-value">{{ $this->updates()->currentBuild() ?? 'Unknown' }}</p>
            </div>
        </div>
        <div class="cp-updates-tile" data-tone="violet">
            <x-filament::icon icon="heroicon-o-tag" class="cp-updates-tile-icon" />
            <div class="min-w-0">
                <p class="cp-updates-tile-label">Latest release</p>
                <p class="cp-updates-tile-value">
                    @if ($release)
                        <a href="{{ $release['url'] }}" target="_blank" rel="noopener noreferrer" class="hover:underline">{{ $release['tag'] }}</a>
                        @if ($release['published_at'])
                            <span class="cp-updates-tile-meta">{{ \Illuminate\Support\Carbon::parse($release['published_at'])->diffForHumans() }}</span>
                        @endif
                    @else
                        Not found
                    @endif
                </p>
            </div>
        </div>
        <div class="cp-updates-tile" data-tone="{{ $active ? 'amber' : ($available ? 'red' : 'emerald') }}" @if ($available && ! $active) data-glow @endif>
            <x-filament::icon
                :icon="$active ? 'heroicon-o-arrow-path' : ($available ? 'heroicon-o-arrow-up-circle' : 'heroicon-o-check-circle')"
                @class(['cp-updates-tile-icon', 'animate-spin' => $active])
            />
            <div class="min-w-0">
                <p class="cp-updates-tile-label">Status</p>
                <p class="cp-updates-tile-value">
                    {{ $active ? 'Updating…' : ($available ? 'Update available' : ($release ? 'Up to date' : 'Cannot check')) }}
                </p>
            </div>
        </div>
    </div>

    @if ($active)
        <x-filament::section icon="heroicon-o-arrow-path" class="cp-updates-card">
            <x-slot name="heading">Updating to {{ $active->to_version }}</x-slot>
            <x-slot name="description">{{ $active->step ?? 'Starting…' }} The log updates by itself.</x-slot>
            <pre class="cp-updates-log">{{ $active->log ?? 'Waiting for the updater to start…' }}</pre>
        </x-filament::section>
    @endif

    @if ($available && $notes)
        <x-filament::section icon="heroicon-o-document-text" collapsible class="cp-updates-card">
            <x-slot name="heading">What's new in {{ $release['name'] }}</x-slot>
            <div class="cp-updates-notes">{{ $notes }}</div>
        </x-filament::section>
    @endif

    <x-filament::section icon="heroicon-o-shield-check" collapsible :collapsed="$failedChecks === 0" class="cp-updates-card">
        <x-slot name="heading">Pre-flight checks</x-slot>
        <x-slot name="description">{{ $failedChecks === 0 ? 'All checks pass.' : $failedChecks.' '.\Illuminate\Support\Str::plural('check', $failedChecks).' must pass before updating.' }}</x-slot>

        <ul class="cp-updates-checks">
            @foreach ($checks as $check)
                <li data-ok="{{ $check['ok'] ? 'true' : 'false' }}">
                    <x-filament::icon :icon="$check['ok'] ? 'heroicon-s-check-circle' : 'heroicon-s-x-circle'" class="cp-updates-check-icon" />
                    <span class="cp-updates-check-label">{{ $check['label'] }}</span>
                    <span class="cp-updates-check-detail">{{ $check['detail'] }}</span>
                </li>
            @endforeach
        </ul>
    </x-filament::section>

    @if ($changes !== [])
        <x-filament::section icon="heroicon-o-pencil-square" collapsible collapsed class="cp-updates-card">
            <x-slot name="heading">Your changes ({{ count($changes) }})</x-slot>
            <x-slot name="description">
                Files changed on this site since the installed release. They are kept when you update unless you untick them in the update dialog.
                @if ($clashes > 0)
                    <span class="font-medium text-amber-600 dark:text-amber-400">{{ $clashes }} {{ \Illuminate\Support\Str::plural('file', $clashes) }} also {{ $clashes === 1 ? 'changes' : 'change' }} in the update.</span>
                @endif
            </x-slot>

            <ul class="cp-updates-files">
                @foreach ($changes as $file)
                    <li data-clash="{{ $file['incoming'] === true ? 'true' : 'false' }}" wire:key="change-{{ md5($file['path']) }}">
                        <x-filament::icon
                            :icon="$file['incoming'] === true ? 'heroicon-s-exclamation-triangle' : 'heroicon-o-document-text'"
                            class="cp-updates-file-icon"
                        />
                        <span class="cp-updates-file-path">{{ $file['path'] }}</span>
                        <span class="cp-updates-file-detail">{{ $this->describeChange($file) }}</span>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif

    {{ $this->form }}

    <x-filament::section icon="heroicon-o-clock" collapsible collapsed class="cp-updates-card">
        <x-slot name="heading">Update history</x-slot>
        <x-slot name="description">{{ $history->isEmpty() ? 'No updates yet.' : 'The last '.$history->count().' updates and their logs.' }}</x-slot>

        <ul class="cp-design-list">
            @forelse ($history as $update)
                <li wire:key="update-{{ $update->id }}" class="block!">
                    <details>
                        <summary class="flex cursor-pointer items-center justify-between gap-3">
                            <span class="min-w-0">
                                <span class="cp-design-list-title">
                                    {{ $update->from_version ?? '?' }} → {{ $update->to_version }}
                                    <x-filament::badge :color="$statusColor($update->status)" size="sm">{{ ucfirst($update->status) }}</x-filament::badge>
                                </span>
                                <span class="cp-design-list-meta block">
                                    {{ $update->starter?->name ?? 'Command line' }} · {{ $update->created_at?->diffForHumans() }}
                                </span>
                            </span>
                            <span class="cp-design-list-meta">View log</span>
                        </summary>
                        <pre class="cp-updates-log mt-3">{{ $update->log }}</pre>
                    </details>
                </li>
            @empty
                <li class="cp-design-list-meta">No updates yet.</li>
            @endforelse
        </ul>
    </x-filament::section>

    <x-filament-actions::modals />
</div>
