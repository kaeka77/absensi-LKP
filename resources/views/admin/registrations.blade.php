@use('App\Models\StudentRegistration')
@use('App\Support\Wib')
<x-layout title="Approval siswa">
    <x-page-heading title="Approval siswa" description="Periksa data siswa dan kelas yang dipilih sebelum mengaktifkan absensinya." />
    <nav class="tabs" aria-label="Status pendaftaran">
        @foreach (StudentRegistration::STATUSES as $key => $label)
            <a href="{{ route('admin.registrations.index', ['status' => $key]) }}" @class(['tab', 'current' => $status === $key])
                @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <section class="card panel">
        @forelse ($registrations as $registration)
            <article class="submission">
                <div class="list-heading">
                    <div>
                        <h2 id="registration-{{ $registration->id }}">{{ $registration->user->name }}</h2>
                        <p>{{ $registration->user->email }} · {{ Wib::date($registration->created_at) }}</p>
                    </div>
                    <span class="status status-{{ $registration->status }}">{{ StudentRegistration::STATUSES[$registration->status] }}</span>
                </div>
                <p><strong>{{ $registration->course->name }}</strong> <small class="muted">{{ $registration->course->code }}</small></p>
                @if ($registration->status === 'pending')
                    <form action="{{ route('admin.registrations.review', $registration) }}" method="post" class="form-stack review-form"
                        aria-labelledby="registration-{{ $registration->id }}">
                        @csrf
                        <div class="form-field">
                            <label for="note-{{ $registration->id }}">Catatan keputusan</label>
                            <textarea name="decision_note" id="note-{{ $registration->id }}" aria-describedby="note-hint-{{ $registration->id }}" rows="2" maxlength="1000"></textarea>
                            <small class="field-hint" id="note-hint-{{ $registration->id }}">Isi alasan jika pendaftaran ditolak.</small>
                        </div>
                        <div class="button-group">
                            <button class="button button-primary" name="decision" value="approved" type="submit">Setujui pendaftaran</button>
                            <button class="button button-danger" name="decision" value="rejected" type="submit">Tolak</button>
                        </div>
                    </form>
                @else
                    <div class="decision-note">
                        <strong>{{ $registration->reviewer->name }} · {{ Wib::date($registration->reviewed_at, 'd M Y, H.i') }} WIB</strong>
                        @if ($registration->decision_note)<p class="preserve-text">{{ $registration->decision_note }}</p>@endif
                    </div>
                @endif
            </article>
        @empty
            <div class="empty"><span class="empty-icon"><x-icon name="people" /></span><strong>Belum ada pendaftaran dengan status ini</strong></div>
        @endforelse
        <x-pager :paginator="$registrations" />
    </section>
</x-layout>
