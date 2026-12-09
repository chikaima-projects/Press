@php
    use App\Services\Media\MediaUsage;
@endphp

@if ($usage === [])
    <div class="cp-media-usage-empty">
        <x-filament::icon icon="heroicon-o-check-circle" class="size-5 text-emerald-600" />
        Not used anywhere. It can be deleted safely.
    </div>
@else
    <ul class="cp-design-list">
        @foreach ($usage as $item)
            <li>
                <div class="min-w-0">
                    <div class="cp-design-list-title">
                        <span class="truncate">{{ $item['title'] }}</span>
                        <span class="text-xs font-normal text-slate-400">{{ $item['kind'] }}</span>
                    </div>
                    @if ($item['places'] !== [])
                        <div class="cp-design-list-meta">{{ implode(', ', $item['places']) }}</div>
                    @endif
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <x-filament::badge :color="MediaUsage::STATE_COLORS[$item['state']]" size="sm">
                        {{ MediaUsage::STATE_LABELS[$item['state']] }}
                    </x-filament::badge>
                    @if ($item['url'])
                        <x-filament::icon-button icon="heroicon-o-pencil-square" :href="$item['url']" tag="a" color="gray" size="sm" label="Edit" />
                    @endif
                </div>
            </li>
        @endforeach
    </ul>

    @if (collect($usage)->every(fn ($item) => in_array($item['state'], [MediaUsage::HISTORY, MediaUsage::TRASHED], true)))
        <p class="cp-media-usage-note">
            Only older versions or binned items use this file. It can be deleted once those versions are pruned or the bin is emptied.
        </p>
    @endif
@endif
