@use('App\Support\Wib')
<x-layout title="Beranda">
    <div class="attendance-overview">
        <x-page-heading title="Absensi hari ini" :description="'Halo, '.auth()->user()->name.'.'" />
        <section class="clock-strip" aria-label="Jam waktu Indonesia Barat">
            <div class="clock-display">
                <x-icon name="clock" size="19" />
                <time data-clock data-time-zone="{{ Wib::ZONE }}" data-server-time="{{ $now->getPreciseTimestamp(3) }}"
                    data-sync-url="{{ route('clock') }}">{{ Wib::date($now, 'H:i:s') }}</time>
                <span>WIB</span>
            </div>
            <p class="clock-date">{{ Wib::date($now, 'l, d M Y') }}</p>
        </section>
    </div>

    <div class="home-grid attendance-grid">
        <section class="dashboard-panel" aria-labelledby="today-heading">
            <div class="section-heading">
                <h2 id="today-heading">Jadwal hari ini</h2>
                <x-weekly-agenda-link />
            </div>
            <div class="cards-stack attendance-cards">
                @forelse ($today as $record)
                    <x-meeting-card :record="$record" :now="$now" />
                @empty
                    <article class="card meeting-card">
                        <div class="meeting-head">
                            <span class="course-icon course-icon-large"><x-icon name="calendar" size="21" /></span>
                            <div class="meeting-info"><h3>Belum ada pertemuan hari ini</h3></div>
                        </div>
                        <x-attendance-hours />
                        <div class="punch-actions">
                            <button type="button" class="button button-primary punch-button" disabled>
                                <x-icon name="in" size="18" /> Hadir
                            </button>
                            <button type="button" class="button button-primary punch-button" disabled>
                                <x-icon name="out" size="18" /> Pulang
                            </button>
                        </div>
                    </article>
                @endforelse
            </div>
        </section>
        <x-weekly-agenda :days="$week" :start="$weekStart" />
    </div>

    <div class="attendance-history">
        <a class="button button-quiet" href="{{ route('history') }}"><x-icon name="history" size="17" /> Lihat riwayat selengkapnya</a>
    </div>
</x-layout>
