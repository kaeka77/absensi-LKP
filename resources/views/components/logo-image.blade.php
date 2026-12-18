@props(['branding', 'alt' => ''])
@php([$width, $height] = $branding->logoDimensions())
<img
    src="{{ route('branding.logo') }}"
    width="{{ $width }}"
    height="{{ $height }}"
    alt="{{ $alt }}"
    {{ $attributes }}
>
