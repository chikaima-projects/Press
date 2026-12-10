@php
    /** @var \App\Filament\Pages\ThemePresets $this */
    $summary = $this->summary();
    $cards = $this->presetCards();
@endphp

<x-filament-panels::page>
    {{-- What the draft uses now. --}}
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm dark:border-white/10 dark:bg-white/5">
        <x-filament::icon icon="heroicon-o-swatch" class="size-5 text-primary-500" />
        <span class="text-gray-600 dark:text-gray-300">
            The design draft uses
            <strong class="text-gray-950 dark:text-white">{{ $summary['label'] ?? 'a custom theme' }}</strong>{{ $summary['label'] && $summary['changed'] ? ', with your changes' : '' }}.
        </span>
        @unless ($summary['published'])
            <x-filament::badge color="warning" size="sm">Not published yet</x-filament::badge>
        @endunless
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4" role="list" aria-label="Theme presets">
        @foreach ($cards as $card)
            <div
                role="listitem"
                wire:key="preset-{{ $card['key'] }}"
                @class([
                    'group relative flex flex-col overflow-hidden rounded-2xl border bg-white shadow-sm transition dark:bg-white/5',
                    'border-primary-500 ring-2 ring-primary-500' => $card['current'],
                    'border-gray-200 hover:-translate-y-0.5 hover:shadow-md dark:border-white/10' => ! $card['current'],
                ])
            >
                <button
                    type="button"
                    wire:click="mountAction('applyPreset', @js(['preset' => $card['key']]))"
                    class="flex flex-1 flex-col text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500"
                    @if ($card['current']) aria-current="true" @endif
                    aria-label="Use the {{ $card['name'] }} theme"
                >
                    {{-- A small sample page in the preset's colours, fonts and corners. --}}
                    <span class="block p-3 pb-0" style="background: {{ $card['surface'] }};">
                        <span class="block overflow-hidden border shadow-sm" style="background: {{ $card['background'] }}; color: {{ $card['text'] }}; border-color: {{ $card['border'] }}; border-radius: {{ $card['radius'] }} {{ $card['radius'] }} 0 0; font-family: {{ $card['body_font'] }};">
                            <span class="flex items-center gap-1.5 border-b px-3 py-2" style="border-color: {{ $card['border'] }};">
                                <span class="size-2.5 rounded-full" style="background: {{ $card['primary'] }};"></span>
                                <span class="h-1.5 w-10 rounded-full" style="background: {{ $card['text'] }}; opacity: .8;"></span>
                                <span class="ms-auto h-1 w-6 rounded-full" style="background: {{ $card['muted'] }}; opacity: .7;"></span>
                                <span class="h-1 w-6 rounded-full" style="background: {{ $card['muted'] }}; opacity: .7;"></span>
                            </span>
                            <span class="block px-3 pt-3 pb-4">
                                <span class="block text-lg leading-tight font-bold" style="font-family: {{ $card['heading_font'] }};">Make it yours</span>
                                <span class="mt-1 block text-[11px] leading-snug" style="color: {{ $card['muted'] }};">A short line of body text in this theme.</span>
                                <span class="mt-3 flex items-center gap-1.5">
                                    <span class="px-2.5 py-1 text-[10px] font-semibold" style="background: {{ $card['primary'] }}; color: {{ $card['primary_contrast'] }}; border-radius: {{ $card['button_radius'] }};">Get started</span>
                                    <span class="border px-2.5 py-1 text-[10px] font-semibold" style="border-color: {{ $card['border'] }}; border-radius: {{ $card['button_radius'] }};">Learn more</span>
                                </span>
                            </span>
                        </span>
                    </span>

                    <span class="flex flex-1 items-start gap-3 border-t border-gray-100 px-4 py-3 dark:border-white/10">
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $card['name'] }}</span>
                                @if ($card['current'])
                                    <x-filament::badge size="sm" color="primary" icon="heroicon-m-check">{{ $card['changed'] ? 'In use, changed' : 'In use' }}</x-filament::badge>
                                @elseif ($card['saved'])
                                    <x-filament::badge size="sm" color="gray">Saved</x-filament::badge>
                                @endif
                            </span>
                            <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400" title="{{ $card['fonts'] }}">{{ $card['fonts'] }}</span>
                        </span>
                        <span class="flex shrink-0 -space-x-1 pt-0.5" aria-hidden="true">
                            @foreach ($card['swatches'] as $swatch)
                                <span class="size-4 rounded-full ring-2 ring-white dark:ring-gray-900" style="background: {{ $swatch }};"></span>
                            @endforeach
                        </span>
                    </span>
                </button>

                @if ($card['saved'])
                    <button
                        type="button"
                        wire:click="mountAction('deletePreset', @js(['preset' => $card['key']]))"
                        class="absolute top-2 right-2 rounded-lg bg-white/90 p-1.5 text-gray-500 opacity-0 shadow-sm transition group-hover:opacity-100 hover:text-danger-600 focus:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger-500 dark:bg-gray-900/90"
                        aria-label="Delete the {{ $card['name'] }} preset"
                        title="Delete preset"
                    >
                        <x-filament::icon icon="heroicon-o-trash" class="size-4" />
                    </button>
                @endif
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
