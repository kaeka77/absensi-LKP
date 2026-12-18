@use('App\Models\SiteBranding')
@php($branding = SiteBranding::forRequest(request()))
<a class="brand" href="{{ route('home') }}" aria-label="{{ $branding->display_name }} — Beranda">
    @if ($branding->show_logo)
        <x-logo-image :branding="$branding" class="brand-logo" />
    @endif
    <span class="brand-name">{{ $branding->display_name }}</span>
</a>
