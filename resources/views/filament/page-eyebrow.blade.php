{{--
    Page banner meta: the screen's icon chip, then a line with its navigation
    group, a link back to the list (on create, edit and view screens) and,
    on list screens, the record count. Replaces Filament's breadcrumbs.
--}}
@php
    use Filament\Pages\Page;
    use Filament\Resources\Pages\ListRecords;
    use Filament\Resources\Pages\Page as ResourcePage;

    $page = collect($scopes ?? [])->first(fn ($scope) => is_string($scope) && is_subclass_of($scope, Page::class));
    $icon = null;
    $group = null;
    $parent = null;
    $count = null;

    if ($page !== null) {
        $isResourcePage = is_subclass_of($page, ResourcePage::class);
        $source = $isResourcePage ? $page::getResource() : $page;
        $icon = $source::getNavigationIcon();
        $group = $source::getNavigationGroup();

        if ($isResourcePage && is_subclass_of($page, ListRecords::class)) {
            try {
                $total = $source::getEloquentQuery()->count();
                $count = number_format($total).' '.($total === 1 ? $source::getModelLabel() : $source::getPluralModelLabel());
            } catch (\Throwable) {
                $count = null;
            }
        } elseif ($isResourcePage && $source::hasPage('index')) {
            $parent = ['label' => $source::getTitleCasePluralModelLabel(), 'url' => $source::getUrl('index')];
        }
    }
@endphp

@if ($icon)
    <span class="cp-page-icon">{{ \Filament\Support\generate_icon_html($icon) }}</span>
    <div class="cp-page-meta">
        {{-- Top-level pages (Media library, Design) have no group: show the site's name from Site Settings. --}}
        <span>{{ $group ?? app(\App\Services\Website\SiteInfo::class)->name() }}</span>
        @if ($parent)
            <span class="cp-page-meta-sep" aria-hidden="true">/</span>
            <a href="{{ $parent['url'] }}" wire:navigate>{{ $parent['label'] }}</a>
        @endif
        @if ($count)
            <span class="cp-page-meta-count">{{ $count }}</span>
        @endif
    </div>
@endif
