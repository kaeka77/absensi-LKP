@use('App\Support\Wib')
<x-layout title="Detail Pertemuan">
    <x-page-heading :title="$meeting->course->name" :description="Wib::date($meeting->starts_at, 'l, d F Y') . ' · ' . Wib::time($meeting->starts_at) . '–' . Wib::time($meeting->ends_at) . ' WIB'">
        <a class="button button-quiet" href="{{ route('admin.courses.show', $meeting->course) }}">Kembali ke jadwal</a>
    </x-page-heading>
    <section class="card panel form-width">
        @if ($editable)
            <h2>Ubah jadwal</h2>
            <form action="{{ route('admin.meetings.update', $meeting) }}" method="post" class="form-stack">
                @csrf
                @method('PATCH')
                <label>Tanggal <input type="date" name="date" value="{{ old('date', Wib::date($meeting->starts_at, 'Y-m-d')) }}" required></label>
                <x-meeting-time-fields :meeting="$meeting" />
                <button type="submit" class="button button-primary"><x-icon name="save" size="17" /> Simpan perubahan</button>
            </form>
            <form action="{{ route('admin.meetings.cancel', $meeting) }}" method="post" class="separated-form" data-confirm="Batalkan pertemuan ini?">
                @csrf
                <button type="submit" class="button button-danger">Batalkan pertemuan</button>
            </form>
        @else
            <h2>{{ $meeting->cancelled_at ? 'Pertemuan dibatalkan' : 'Jadwal dikunci' }}</h2>
            <p class="muted">{{ $meeting->cancelled_at ? 'Pertemuan ini dikeluarkan dari rekap.' : 'Pertemuan ini memiliki catatan absensi.' }}</p>
        @endif
    </section>
</x-layout>
