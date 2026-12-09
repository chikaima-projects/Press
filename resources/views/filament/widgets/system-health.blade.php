@php
    $styles = [
        'ok' => ['icon' => 'heroicon-m-check-circle', 'class' => 'cp-health-ok', 'label' => 'Working'],
        'warning' => ['icon' => 'heroicon-m-exclamation-triangle', 'class' => 'cp-health-warning', 'label' => 'Check'],
        'failed' => ['icon' => 'heroicon-m-x-circle', 'class' => 'cp-health-failed', 'label' => 'Not working'],
        'off' => ['icon' => 'heroicon-m-minus-circle', 'class' => 'cp-health-off', 'label' => 'Off'],
    ];
    $problems = collect($checks)->whereIn('status', ['warning', 'failed'])->count();
@endphp

<x-filament-widgets::widget>
    <x-filament::section
        icon="heroicon-o-heart"
        :collapsible="true"
        :collapsed="$problems === 0"
        heading="System health"
        :description="$problems === 0 ? 'Everything the website depends on is working.' : $problems.' '.str('item')->plural($problems).' need a look.'"
    >
        <ul class="cp-health">
            @foreach ($checks as $check)
                @php($style = $styles[$check['status']])
                <li class="cp-health-row {{ $style['class'] }}">
                    <x-filament::icon :icon="$style['icon']" class="cp-health-icon" />
                    <span class="cp-health-label">{{ $check['label'] }}</span>
                    <span class="cp-health-status">{{ $style['label'] }}</span>
                    <span class="cp-health-message">{{ $check['message'] }}</span>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
