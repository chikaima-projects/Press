@php
    $usage = $this->usage();
@endphp
@if ($usage === [])
    <p class="cp-media-usage-empty">Not used anywhere yet. Add it to a page with the Reusable section block.</p>
@else
    <ul class="cp-section-usage">
        @foreach ($usage as $use)
            <li>
                <x-filament::badge size="sm" color="gray">{{ $use['kind'] }}</x-filament::badge>
                @if ($use['url'])
                    <a href="{{ $use['url'] }}" class="cp-section-usage-title">{{ $use['title'] }}</a>
                @else
                    <span class="cp-section-usage-title">{{ $use['title'] }}</span>
                @endif
                @if ($use['live'])
                    <x-filament::badge size="sm" color="success">Live</x-filament::badge>
                @endif
                @if ($use['draft'] && ! $use['live'])
                    <x-filament::badge size="sm" color="warning">Draft</x-filament::badge>
                @endif
            </li>
        @endforeach
    </ul>
@endif
