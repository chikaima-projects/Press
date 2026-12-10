{{-- Theme presets as cards: click one to use it (asks first, as it replaces the draft's colours, fonts and layout). --}}
@php
    $cards = $this->presetCards();
@endphp
<div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" role="list" aria-label="Theme presets">
    @foreach ($cards as $card)
        <button
            type="button"
            role="listitem"
            wire:click="mountAction('applyPreset', @js(['preset' => $card['key']]))"
            @class([
                'group relative flex flex-col overflow-hidden rounded-xl border bg-white text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-white/5',
                'border-primary-500 ring-1 ring-primary-500' => $card['current'],
                'border-gray-200 hover:border-primary-300 hover:shadow-sm dark:border-white/10' => ! $card['current'],
            ])
            @if ($card['current']) aria-current="true" @endif
        >
            {{-- A tiny page in the preset's own colours and heading font. --}}
            <span class="flex h-24 items-end gap-3 px-4 pb-3" style="background: {{ $card['background'] }}; color: {{ $card['text'] }};">
                <span class="text-3xl leading-none font-semibold" style="font-family: {{ $card['heading_font'] }};">Aa</span>
                <span class="mb-1 flex flex-1 flex-col gap-1.5">
                    <span class="h-1.5 w-4/5 rounded-full" style="background: {{ $card['text'] }}; opacity: .75;"></span>
                    <span class="h-1.5 w-3/5 rounded-full" style="background: {{ $card['muted'] }}; opacity: .6;"></span>
                    <span class="mt-1 h-4 w-14" style="background: {{ $card['primary'] }}; border-radius: {{ $card['radius'] }};"></span>
                </span>
            </span>
            <span class="flex items-center gap-1 border-t border-gray-100 px-4 pt-3 dark:border-white/10">
                @foreach ($card['swatches'] as $swatch)
                    <span class="size-4 rounded-full ring-1 ring-black/10" style="background: {{ $swatch }};"></span>
                @endforeach
            </span>
            <span class="flex flex-1 flex-col px-4 pt-2 pb-3">
                <span class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
                    {{ $card['name'] }}
                    @if ($card['current'])
                        <x-filament::badge size="sm" color="primary">{{ $card['changed'] ? 'In use, changed' : 'In use' }}</x-filament::badge>
                    @elseif ($card['saved'])
                        <x-filament::badge size="sm" color="gray">Saved</x-filament::badge>
                    @endif
                </span>
                <span class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $card['fonts'] }}</span>
            </span>
        </button>
    @endforeach
</div>
