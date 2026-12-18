@use('App\Models\AttendanceRequest')
@use('App\Support\Wib')
<x-layout title="Pengajuan">
    <x-page-heading title="Pengajuan absensi" description="Ajukan izin, sakit, atau koreksi untuk satu pertemuan." />
    <div class="split-grid">
        <section class="card panel">
            <h2>Pengajuan baru</h2>
            @if ($records->isNotEmpty())
                <form method="post" action="{{ route('requests.store') }}" class="form-stack" data-request-form>
                    @csrf
                    <label>Pertemuan
                        <select name="attendance_id" required>
                            <option value="">Pilih pertemuan</option>
                            @foreach ($records as $record)
                                <option value="{{ $record->id }}" @selected(old('attendance_id') == $record->id)>
                                    {{ $record->meeting->course->name }} · {{ Wib::date($record->meeting->starts_at, 'd M Y, H.i') }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label>Jenis pengajuan
                        <select name="kind" required>
                            <option value="">Pilih jenis</option>
                            @foreach (AttendanceRequest::KINDS as $key => $label)
                                <option value="{{ $key }}" @selected(old('kind') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="form-stack" data-correction>
                        <p class="muted">Isi hanya waktu yang ingin dikoreksi. Gunakan WIB.</p>
                        <label>Waktu masuk
                            <input type="datetime-local" name="proposed_in_at" step="1" value="{{ old('proposed_in_at') }}">
                        </label>
                        <label>Waktu pulang
                            <input type="datetime-local" name="proposed_out_at" step="1" value="{{ old('proposed_out_at') }}">
                        </label>
                    </div>
                    <label>Alasan
                        <textarea name="reason" rows="4" maxlength="1000" required>{{ old('reason') }}</textarea>
                    </label>
                    <button type="submit" class="button button-primary">Kirim pengajuan</button>
                </form>
            @else
                <p class="muted">Pengajuan tersedia setelah kamu terdaftar pada sebuah pertemuan.</p>
            @endif
        </section>
        <section class="card panel">
            <h2>Pengajuan saya</h2>
            @forelse ($submissions as $submission)
                <x-submission :submission="$submission" />
            @empty
                <div class="empty compact"><span class="empty-icon"><x-icon name="request" /></span><strong>Belum ada pengajuan</strong></div>
            @endforelse
            <x-pager :paginator="$submissions" />
        </section>
    </div>
</x-layout>
