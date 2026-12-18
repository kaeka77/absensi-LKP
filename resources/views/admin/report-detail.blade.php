@use('App\Support\Wib')
@use('App\Support\PunchAction')
<x-layout title="Detail Absensi">
    <x-page-heading :title="$attendance->user->name"
        :description="$attendance->meeting->course->name . ' · ' . Wib::date($attendance->meeting->starts_at, 'l, d F Y')">
        <a class="button button-quiet" href="{{ route('admin.reports.index') }}">Kembali ke rekap</a>
    </x-page-heading>
    <div class="split-grid">
        <section class="card panel">
            <div class="list-heading"><h2>Catatan kehadiran</h2><x-record-status :record="$attendance" :now="$now" /></div>
            @foreach (PunchAction::cases() as $action)
                @continue($action->isBreak() && ! $attendance->meeting->hasBreak())
                @php
                    $column = $action->value;
                    $label = $action === PunchAction::Entry ? 'Masuk' : $action->label();
                    $time = $attendance->recordedTime($action);
                    $original = $attendance->{$column.'_at'};
                    $corrected = $action->isBreak() ? null : $attendance->{'corrected_'.$column.'_at'};
                    $latitude = $attendance->{$column.'_latitude'};
                    $longitude = $attendance->{$column.'_longitude'};
                    $accuracy = $attendance->{$column.'_accuracy'};
                @endphp
                <dl class="detail-list">
                    <div><dt>{{ $label }}</dt><dd>{{ $time ? Wib::time($time, true) . ' WIB' : '—' }}</dd></div>
                    @if ($corrected)<div><dt>Waktu perangkat tercatat</dt><dd>{{ $original ? Wib::time($original, true) . ' WIB' : '—' }}</dd></div>@endif
                    @if (isset($latitude, $longitude))
                        <div>
                            <dt>Lokasi saat {{ strtolower($label) }}</dt>
                            <dd>{{ $latitude }}, {{ $longitude }}<small>Akurasi ±{{ number_format($accuracy, 0, ',', '.') }} m</small></dd>
                        </div>
                        <div><dt></dt><dd><a class="text-link" href="https://www.openstreetmap.org/?mlat={{ $latitude }}&amp;mlon={{ $longitude }}#map=17/{{ $latitude }}/{{ $longitude }}" target="_blank" rel="noopener noreferrer">Lihat di peta</a></dd></div>
                    @endif
                </dl>
            @endforeach
        </section>
        <section class="card panel">
            <h2>Riwayat pengajuan</h2>
            @forelse ($attendance->requests->sortByDesc('created_at') as $submission)
                <x-submission :submission="$submission" />
            @empty
                <div class="empty compact"><span class="empty-icon"><x-icon name="request" /></span><strong>Belum ada pengajuan</strong></div>
            @endforelse
        </section>
    </div>
</x-layout>
