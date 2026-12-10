{{-- Website types (starter templates): click one to switch, after a warning of what it changes. --}}
@php
    $types = $this->siteTypeCards();
@endphp
<div class="grid grid-cols-1 gap-2.5 md:grid-cols-2" role="list" aria-label="Website types">
    @foreach ($types as $type)
        <button
            type="button"
            role="listitem"
            wire:click="mountAction('changeSiteType', @js(['template' => $type['key']]))"
            @class([
                'flex items-start gap-3 rounded-xl border bg-white p-3 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-white/5',
                'border-primary-500 ring-1 ring-primary-500' => $type['current'],
                'border-gray-200 hover:border-primary-300 hover:shadow-sm dark:border-white/10' => ! $type['current'],
            ])
            @if ($type['current']) aria-current="true" @endif
        >
            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-300">
                <x-filament::icon :icon="$type['icon']" class="size-5" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
                    {{ $type['name'] }}
                    @if ($type['current'])
                        <x-filament::badge size="sm" color="primary">Current</x-filament::badge>
                    @endif
                </span>
                <span class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-gray-500 dark:text-gray-400">{{ $type['description'] }}</span>
            </span>
        </button>
    @endforeach
</div>
