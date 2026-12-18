@use('App\Support\Wib')
<x-layout title="Hari libur">
    <x-page-heading :title="'Tanggal merah '.$year" description="Libur nasional dan cuti bersama di Indonesia. Jadwal kelas tetap mengikuti pengumuman LKP." />
    <nav class="tabs" aria-label="Tahun kalender libur">
        @foreach ($years as $option)
            <a href="{{ route('holidays.index', ['tahun' => $option]) }}" @class(['tab', 'current' => $option === $year])
                @if ($option === $year) aria-current="page" @endif>{{ $option }}</a>
        @endforeach
    </nav>

    @if ($holidays)
        <div class="split-grid">
            @foreach (['national' => 'Libur nasional', 'joint' => 'Cuti bersama'] as $type => $label)
                <section class="card" aria-labelledby="holiday-{{ $type }}">
                    <div class="card-heading"><h2 id="holiday-{{ $type }}">{{ $label }}</h2></div>
                    <ul class="holiday-list" role="list">
                        @foreach ($holidays[$type] as $monthDay => $name)
                            @php($date = $year.'-'.$monthDay)
                            <li class="list-row">
                                <span @class(['course-icon', 'holiday-icon' => $type === 'national'])><x-icon name="calendar" size="17" /></span>
                                <div class="list-main">
                                    <strong>{{ $name }}</strong>
                                    <time datetime="{{ $date }}">{{ Wib::date(Wib::parse($date), 'l, d F Y') }}</time>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
        <p class="page-section"><a class="text-link" href="{{ $holidays['source'] }}">Lihat SKB resmi {{ $year }}</a></p>
    @else
        <div class="card empty"><strong>Kalender {{ $year }} belum tersedia</strong><p>Pilih tahun lain untuk melihat kalender yang sudah tersedia.</p></div>
    @endif
</x-layout>
