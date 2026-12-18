@props(['name', 'size' => 20])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>
    @switch($name)

        @case('home') <path d="m3 10 9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m-13 5h2m4 0h2m-8 3h2"/> @break
        @case('history') <path d="M3 12a9 9 0 1 0 2.6-6.4L3 8m0-5v5h5m4-1v5l3 2"/> @break
        @case('request') <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8m-8 4h5"/> @break
        @case('person') <circle cx="12" cy="7.5" r="3.5"/><path d="M5 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1"/> @break
        @case('settings') <circle cx="12" cy="12" r="3"/><path d="m9.4 3-.7 2.4-2 .9-2.2-.9-1.7 2.9 1.7 1.7v2.4l-1.7 1.7 1.7 2.9 2.2-.8 2 .9.7 2.4h3.4l.7-2.4 2-.9 2.2.8 1.7-2.9-1.7-1.7V10l1.7-1.7-1.7-2.9-2.2.9-2-.9-.7-2.4z" transform="translate(1 1)"/> @break
        @case('people') <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/><circle cx="9" cy="7" r="4"/> @break
        @case('chart') <path d="M4 4v15a1 1 0 0 0 1 1h15M9 15v-3m4 3V8m4 7v-5"/> @break
        @case('logout') <path d="M10 17l5-5-5-5m5 5H3m9-8h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('in') <path d="M13 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5m-2-12 4 4-4 4m4-4H3"/> @break
        @case('out') <path d="M11 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m6-12 4 4-4 4m4-4H9"/> @break
        @case('pin') <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/> @break
        @case('check') <path d="m5 12 4 4L19 6"/> @break
        @case('lock') <rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v2"/> @break
        @case('download') <path d="M12 3v12m-4-4 4 4 4-4m-12 5v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/> @break
        @case('eye') <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/> @break
        @case('eye-off') <path d="m3 3 18 18M9.2 6.4A11 11 0 0 1 12 6c6.4 0 10 6 10 6a17 17 0 0 1-3.3 3.5m-3.9 2.1c-.9.3-1.8.4-2.8.4-6.4 0-10-6-10-6a17 17 0 0 1 4.1-4.1M10.2 10.2a2.5 2.5 0 0 0 3.6 3.6"/> @break
        @case('pencil') <path d="m15 5 4 4M4 20l4.5-1 11-11a2.8 2.8 0 0 0-4-4l-11 11z"/> @break
        @case('trash') <path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M5 6l1 13a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-13M10 10v7m4-7v7"/> @break
        @case('save') <path d="M5 3h12l4 4v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm2 0v6h9V3M7 21v-7h10v7"/> @break
        @case('upload') <path d="M12 16V4m-4 4 4-4 4 4m-12 8v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/> @break
        @case('image') <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m4 17 4-3 3 2 5-6 5 6"/> @break
        @case('type') <path d="M4 7V5h16v2m-8-2v14m-3 0h6"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('mail') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('alert') <circle cx="12" cy="12" r="9"/><path d="M12 7v5m0 4h.01"/> @break
    @endswitch
</svg>
