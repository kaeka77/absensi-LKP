@props(['title', 'description'])
<x-layout :title="$title" standalone>
    <main class="login-shell">
        <section class="login-cover" aria-label="Portal absensi">
            <x-brand />
            <div class="login-cover-content">
                <p class="login-cover-title">Portal absensi kelas</p>
                <p>Lihat jadwal dan catat kehadiran di setiap pertemuan.</p>
            </div>
        </section>
        <section class="login-main" aria-labelledby="auth-heading">
            <div class="login-form">
                <h1 id="auth-heading">{{ $title }}</h1>
                <p>{{ $description }}</p>
                <x-notices />
                {{ $slot }}
            </div>
        </section>
    </main>
</x-layout>
