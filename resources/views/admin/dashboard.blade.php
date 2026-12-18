@use('App\Support\Wib')
@php($date = Wib::date($now, 'Y-m-d'))
<x-layout title="Beranda Admin">
    <x-page-heading title="Ringkasan absensi" description="Pantau kehadiran siswa dan pengajar hari ini.">
        <time class="date-chip" datetime="{{ $date }}"><x-icon name="calendar" size="16" /> {{ Wib::date($now, 'd M Y') }}</time>
        <x-weekly-agenda-link />
    </x-page-heading>
    <div class="home-grid admin-dashboard-grid">
        <div class="cards-stack dashboard-primary">
            <dl class="metric-grid">
                @foreach ([
                    ['calendar', count($meetings), 'Pertemuan', 'upcoming'],
                    ['check', ($counts['present'] ?? 0) + ($counts['late'] ?? 0), 'Hadir', 'present'],
                    ['clock', $counts['late'] ?? 0, 'Terlambat', 'late'],
                    ['alert', $counts['absent'] ?? 0, 'Alpa', 'absent'],
                ] as [$icon, $value, $caption, $tone])
                    <div class="card metric">
                        <dt>{{ $caption }} <span class="metric-icon status-{{ $tone }}"><x-icon :name="$icon" size="15" /></span></dt>
                        <dd>{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            <section class="dashboard-panel" aria-labelledby="admin-meetings-heading">
                <div class="section-heading">
                    <h2 id="admin-meetings-heading">Pertemuan hari ini</h2>
                    <a class="text-link" href="{{ route('admin.courses.index') }}">Kelola jadwal</a>
                </div>
                <div class="card dashboard-list">
                    @forelse ($meetings as $meeting)
                        <div class="list-row">
                            <span class="course-icon"><x-icon name="calendar" size="18" /></span>
                            <div class="list-main">
                                <strong>{{ $meeting->course->name }}</strong>
                                <small>{{ Wib::time($meeting->starts_at) }}–{{ Wib::time($meeting->ends_at) }} WIB · {{ $meeting->attendances->count() }} peserta</small>
                            </div>
                            <a class="text-link" href="{{ route('admin.reports.index', ['course' => $meeting->course_id, 'from' => $date, 'until' => $date]) }}">Rekap</a>
                        </div>
                    @empty
                        <div class="empty"><span class="empty-icon"><x-icon name="calendar" /></span><strong>Belum ada pertemuan hari ini</strong></div>
                    @endforelse
                </div>
            </section>
            <section class="dashboard-panel" aria-labelledby="admin-requests-heading">
                <div class="section-heading"><h2 id="admin-requests-heading">Pengajuan</h2></div>
                <div class="card panel dashboard-list callout">
                    <span class="course-icon course-icon-large"><x-icon name="request" size="21" /></span>
                    <div><h3>{{ $pending }} menunggu keputusan</h3><p>Periksa pengajuan izin, sakit, dan koreksi.</p></div>
                    <a class="button button-quiet" href="{{ route('admin.requests.index') }}">Buka pengajuan</a>
                </div>
            </section>
        </div>
        <x-weekly-agenda :days="$week" :start="$weekStart" />
    </div>
</x-layout>
