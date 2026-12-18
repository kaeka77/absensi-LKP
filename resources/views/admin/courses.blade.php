<x-layout title="Kelas & Jadwal">
    <x-page-heading title="Kelas dan jadwal" description="Atur anggota, jadwal mingguan, dan pertemuan pengganti." />
    <div class="split-grid split-narrow">
        <section class="card panel">
            <h2>Kelas baru</h2>
            <form action="{{ route('admin.courses.store') }}" method="post" class="form-stack">
                @csrf
                <label>Nama kelas <input name="name" value="{{ old('name') }}" maxlength="100" required placeholder="Contoh Bahasa Inggris Dasar"></label>
                <label>Kode kelas <input name="code" value="{{ old('code') }}" maxlength="24" required placeholder="ING-A01"></label>
                <button type="submit" class="button button-primary"><x-icon name="plus" size="17" /> Tambah kelas</button>
            </form>
        </section>
        <section class="card">
            <div class="card-heading"><h2>Daftar kelas</h2></div>
            @forelse ($courses as $course)
                <div class="list-row">
                    <span class="course-icon"><x-icon name="calendar" size="18" /></span>
                    <div class="list-main"><strong>{{ $course->name }}</strong><small>{{ $course->code }} · {{ $course->members_count }} anggota · {{ $course->meetings_count }} pertemuan</small></div>
                    <a class="text-link" href="{{ route('admin.courses.show', $course) }}">Kelola<span class="sr-only"> {{ $course->name }}</span></a>
                </div>
            @empty
                <div class="empty compact"><strong>Belum ada kelas</strong></div>
            @endforelse
            <x-pager :paginator="$courses" />
        </section>
    </div>
</x-layout>
