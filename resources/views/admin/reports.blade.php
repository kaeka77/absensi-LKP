<x-layout title="Rekap">
    <x-page-heading title="Rekap absensi" description="Cari kehadiran siswa dan pengajar berdasarkan kelas atau tanggal.">
        <a class="button button-primary" href="{{ route('admin.reports.export', array_filter($filters)) }}"><x-icon name="download" size="18" /> Unduh CSV</a>
    </x-page-heading>
    <search aria-label="Filter rekap absensi">
    <form action="{{ route('admin.reports.index') }}" method="get" class="card panel report-filters">
        <label>Kelas
            <select name="course">
                <option value="">Semua kelas</option>
                @foreach ($courses as $course)
                    <option value="{{ $course->id }}" @selected(($filters['course'] ?? null) == $course->id)>{{ $course->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Dari tanggal <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
        <label>Sampai tanggal <input type="date" name="until" value="{{ $filters['until'] ?? '' }}"></label>
        <label>Nama <input name="name" value="{{ $filters['name'] ?? '' }}" placeholder="Cari nama"></label>
        <label>Peran
            <select name="role">
                <option value="">Semua peran</option>
                <option value="student" @selected(($filters['role'] ?? null) === 'student')>Siswa</option>
                <option value="teacher" @selected(($filters['role'] ?? null) === 'teacher')>Pengajar</option>
            </select>
        </label>
        <div class="button-group"><button class="button button-primary" type="submit">Terapkan</button><a class="button button-quiet" href="{{ route('admin.reports.index') }}">Reset</a></div>
    </form>
    </search>
    <section class="card page-section">
        <x-record-table :records="$records" :now="$now" mode="admin" />
        <x-pager :paginator="$records" />
    </section>
</x-layout>
