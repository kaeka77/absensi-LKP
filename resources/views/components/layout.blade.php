@props(['title', 'standalone' => false])
@use('App\Models\SiteBranding')
@php
    $branding = SiteBranding::forRequest(request());
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f4f7fb">
    <title>{{ $title }} · {{ $branding->display_name }}</title>
    <link rel="icon" href="{{ route('branding.logo') }}">
    <link rel="stylesheet" href="{{ asset('app.css') }}">
    <script src="{{ asset('app.js') }}" defer></script>
</head>
<body>
    @if (auth()->check() && ! $standalone)
        @php
            $user = auth()->user();
            $navigation = match ($user->role) {
                'admin' => [
                    ['home', 'home', 'Beranda'],
                    ['admin.accounts.*', 'people', 'Akun', 'admin.accounts.index'],
                    ['admin.registrations.*', 'check', 'Approval siswa', 'admin.registrations.index'],
                    ['admin.courses.*|admin.meetings.*', 'calendar', 'Kelas', 'admin.courses.index'],
                    ['admin.requests.*', 'request', 'Pengajuan', 'admin.requests.index'],
                    ['admin.reports.*', 'chart', 'Rekap', 'admin.reports.index'],
                    ['admin.settings.*|admin.branding.*', 'settings', 'Pengaturan', 'admin.settings.index', true],
                ],
                'teacher' => [
                    ['home', 'home', 'Beranda'], ['teaching*', 'calendar', 'Kelas Saya', 'teaching'],
                    ['history', 'history', 'Riwayat'], ['requests.*', 'request', 'Pengajuan', 'requests.index'],
                ],
                default => [
                    ['home', 'home', 'Beranda'], ['history', 'history', 'Riwayat'],
                    ['requests.*', 'request', 'Pengajuan', 'requests.index'],
                    ['holidays.index', 'calendar', 'Hari libur'],
                    ['profile.*', 'person', 'Profil', 'profile.edit'],
                ],
            };
            $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
        @endphp
        <div class="shell">
            <aside class="sidebar">
                <div class="sidebar-top"><x-brand /></div>
                <nav class="navigation" aria-label="Navigasi utama">
                    @foreach ($navigation as $item)
                        @php($active = request()->routeIs(...explode('|', $item[0])))
                        <a href="{{ route($item[3] ?? $item[0]) }}" @class(['nav-item', 'nav-item-desktop' => $item[4] ?? false]) @if ($active) aria-current="page" @endif>
                            <x-icon :name="$item[1]" size="18" />
                            <span>{{ $item[2] }}</span>
                        </a>
                    @endforeach
                </nav>
                <div class="sidebar-bottom">
                    <div class="identity">
                        <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                        <div class="identity-text"><strong>{{ $user->name }}</strong><small>{{ $user->roleLabel() }}</small></div>
                    </div>
                    <x-logout-trigger icon-only />
                </div>
            </aside>
            <div class="workspace">
                <header class="topbar">
                    <div class="topbar-brand"><x-brand /></div>
                    <span class="topbar-label">{{ $title }}</span>
                    <div class="identity topbar-account">
                        <span class="avatar" role="img" aria-label="{{ $user->name }}">{{ $initials }}</span>
                        @if ($user->role === 'admin')
                            <a class="icon-button" href="{{ route('admin.settings.index') }}" title="Pengaturan" aria-label="Pengaturan"
                                @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif><x-icon name="settings" size="19" /></a>
                        @endif
                        <x-logout-trigger icon-only />
                    </div>
                </header>
                <main id="main" class="main">
                    <x-notices />
                    {{ $slot }}
                </main>
            </div>
        </div>
    @else
        {{ $slot }}
    @endif
    @stack('dialogs')
</body>
</html>
