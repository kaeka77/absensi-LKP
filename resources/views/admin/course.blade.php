@use('App\Support\Wib')
@use('App\Support\WeeklySchedule')
@use('App\Support\MeetingHours')
@php
    $schedule = $course->weekly_schedule;
    $weekdayError = $errors->first('weekdays') ?: $errors->first('weekdays.*');
    $selectedDays = (array) old('weekdays', $weekdayError ? [] : ($schedule['weekdays'] ?? []));
@endphp
<x-layout title="Kelola Kelas">
    <x-page-heading :title="$course->name" :description="$course->code">
        <a class="button button-quiet" href="{{ route('admin.courses.index') }}">Kembali ke kelas</a>
    </x-page-heading>
    <div class="split-grid">
        <section class="card panel">
            <h2>Detail dan anggota</h2>
            <form action="{{ route('admin.courses.update', $course) }}" method="post" class="form-stack">
                @csrf
                @method('PATCH')
                <label>Nama kelas <input name="name" value="{{ old('name', $course->name) }}" maxlength="100" required></label>
                <label>Kode kelas <input name="code" value="{{ old('code', $course->code) }}" maxlength="24" required></label>
                <fieldset>
                    <legend>Anggota kelas</legend>
                    @if ($people->isNotEmpty())
                        <search class="member-filter" aria-label="Filter anggota kelas" data-member-filter hidden>
                            <fieldset>
                                <legend class="sr-only">Tampilkan anggota berdasarkan peran</legend>
                                <div class="member-filter-options">
                                    @foreach (['all' => 'Semua', 'student' => 'Murid', 'teacher' => 'Pengajar'] as $role => $label)
                                        <label class="checkbox-field" for="member-filter-{{ $role }}">
                                            <input type="radio" name="member_role_filter" id="member-filter-{{ $role }}" value="{{ $role }}" @checked($role === 'all')>
                                            {{ $label }}
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <p class="muted" role="status" data-member-filter-feedback></p>
                        </search>
                    @endif
                    <div class="member-picker">
                        @forelse ($people as $person)
                            <label class="checkbox-field" data-member-role="{{ $person->role }}">
                                <input type="checkbox" name="members[]" value="{{ $person->id }}" @checked(in_array($person->id, (array) old('members', $selectedIds)))>
                                <span>{{ $person->name }}<small>{{ $person->roleLabel() }}@unless($person->active) · Nonaktif @endunless</small></span>
                            </label>
                        @empty
                            <p class="muted">Tambahkan akun siswa atau pengajar terlebih dahulu.</p>
                        @endforelse
                    </div>
                </fieldset>
                <button type="submit" class="button button-primary"><x-icon name="save" size="17" /> Simpan kelas</button>
            </form>
        </section>
        <div class="cards-stack">
            <section class="card panel">
                <h2 id="weekly-schedule-heading">Jadwal rutin</h2>
                <form action="{{ route('admin.courses.recurring', $course) }}" method="post" class="form-stack" aria-labelledby="weekly-schedule-heading">
                    @csrf
                    <fieldset class="schedule-days"
                        aria-describedby="weekly-days-hint{{ $weekdayError ? ' weekly-days-error' : '' }}">
                        <legend>Hari pertemuan <span class="required-mark" aria-hidden="true">*</span></legend>
                        <p id="weekly-days-hint" class="field-hint">Pilih satu atau beberapa hari. Jadwal berulang setiap minggu pada jam yang sama.</p>
                        <div class="weekday-picker">
                            @foreach (WeeklySchedule::DAYS as $number => $day)
                                <label class="checkbox-field" for="weekly-day-{{ $number }}">
                                    <input type="checkbox" id="weekly-day-{{ $number }}" name="weekdays[]" value="{{ $number }}"
                                        @checked(in_array($number, $selectedDays)) @if ($weekdayError) aria-invalid="true" @endif>
                                    <span>{{ $day }}</span>
                                </label>
                            @endforeach
                        </div>
                        @if ($weekdayError)<p class="field-error" id="weekly-days-error">{{ $weekdayError }}</p>@endif
                    </fieldset>
                    <x-meeting-time-fields :schedule="$schedule" prefix="weekly_" />
                    <button type="submit" class="button button-primary"><x-icon name="save" size="17" /> Simpan jadwal mingguan</button>
                </form>
                @if ($schedule)
                    <form action="{{ route('admin.courses.recurring.destroy', $course) }}" method="post" class="separated-form"
                        data-confirm="Hentikan jadwal rutin kelas ini? Pertemuan rutin mendatang tanpa aktivitas akan dihapus dari jadwal.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button button-danger">Hentikan jadwal rutin</button>
                    </form>
                @endif
            </section>
            <details class="card panel meeting-disclosure" @if ($errors->hasAny(['date', ...array_keys(MeetingHours::COLUMNS)])) open @endif>
                <summary id="single-meeting-heading">Tambah satu pertemuan</summary>
                <form action="{{ route('admin.courses.meetings.store', $course) }}" method="post" class="form-stack" aria-labelledby="single-meeting-heading">
                    @csrf
                    <label>Tanggal <input type="date" name="date" value="{{ old('date') }}" required></label>
                    <x-meeting-time-fields />
                    <button type="submit" class="button button-quiet"><x-icon name="plus" size="17" /> Tambah pertemuan</button>
                </form>
            </details>
        </div>
    </div>
    <section class="card page-section">
        <div class="card-heading"><h2>Daftar pertemuan</h2></div>
        @forelse ($meetings as $meeting)
            <div class="list-row">
                <span class="course-icon"><x-icon name="calendar" size="18" /></span>
                <div class="list-main">
                    <strong>{{ Wib::date($meeting->starts_at, 'l, d F Y') }}</strong>
                    <small>{{ Wib::time($meeting->starts_at) }}–{{ Wib::time($meeting->ends_at) }} WIB</small>
                </div>
                @if ($meeting->cancelled_at)<span class="status status-cancelled">Dibatalkan</span>@endif
                <a class="text-link" href="{{ route('admin.meetings.edit', $meeting) }}">Detail<span class="sr-only"> {{ Wib::date($meeting->starts_at) }}</span></a>
            </div>
        @empty
            <div class="empty compact"><strong>Belum ada pertemuan</strong></div>
        @endforelse
        <x-pager :paginator="$meetings" />
    </section>
</x-layout>
