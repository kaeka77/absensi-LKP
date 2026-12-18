@use('App\Support\Wib')
<x-layout title="Kelas Saya">
    <x-page-heading title="Kelas yang saya ajar" description="Buka pertemuan untuk melihat daftar kehadiran." />
    <section class="card">
        @forelse ($meetings as $meeting)
            <div class="list-row">
                <span class="course-icon"><x-icon name="calendar" size="18" /></span>
                <div class="list-main">
                    <strong>{{ $meeting->course->name }}</strong>
                    <small>{{ Wib::date($meeting->starts_at, 'l, d M Y') }} · {{ Wib::time($meeting->starts_at) }}–{{ Wib::time($meeting->ends_at) }} WIB</small>
                </div>
                @if ($meeting->cancelled_at)<span class="status status-cancelled">Dibatalkan</span>@endif
                <a class="text-link" href="{{ route('teaching.roster', $meeting) }}">Kehadiran</a>
            </div>
        @empty
            <div class="empty"><span class="empty-icon"><x-icon name="calendar" /></span><strong>Belum ada pertemuan</strong></div>
        @endforelse
        <x-pager :paginator="$meetings" />
    </section>
</x-layout>
