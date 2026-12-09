{{-- Public website metadata, built by App\Services\Website\Seo. Rendered on the server so crawlers see it with or without SSR. --}}
@if (! empty($seo['description']))
<meta name="description" content="{{ $seo['description'] }}">
@endif
<meta name="robots" content="{{ $seo['robots'] }}">
@if (! empty($seo['canonical']))
<link rel="canonical" href="{{ $seo['canonical'] }}">
@endif
@if (\App\Support\Features::module('blog'))
<link rel="alternate" type="application/rss+xml" title="{{ app(\App\Services\Website\SiteInfo::class)->name() }}" href="{{ route('website.feed') }}">
@endif
@foreach ($seo['og'] ?? [] as $property => $content)
<meta property="og:{{ $property }}" content="{{ $content }}">
@endforeach
@foreach ($seo['article'] ?? [] as $property => $content)
@foreach ((array) $content as $value)
<meta property="article:{{ $property === 'tags' ? 'tag' : $property }}" content="{{ $value }}">
@endforeach
@endforeach
@foreach ($seo['twitter'] ?? [] as $name => $content)
<meta name="twitter:{{ $name }}" content="{{ $content }}">
@endforeach
@if (! empty($seo['json_ld']))
<script type="application/ld+json">{!! json_encode($seo['json_ld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
