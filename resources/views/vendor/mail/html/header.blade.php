@inject('siteInfo', App\Services\Website\SiteInfo::class)

@props(['url'])
<tr>
    <td class="header">
        <a href="{{ $url }}" style="display: inline-block;">
            {{-- Email apps handle dark mode unevenly, so emails always use the normal logo. --}}
            <img src="{{ $siteInfo->logoUrl() }}" class="logo" alt="{{ $siteInfo->name() }}">
        </a>
    </td>
</tr>
