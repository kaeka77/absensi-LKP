@use('App\Models\StudentRegistration')
@php($pending = $registration->status === 'pending')
<x-auth-page :title="$pending ? 'Pendaftaran sedang ditinjau' : 'Pendaftaran ditolak'"
    :description="$pending ? 'Admin akan memeriksa pendaftaranmu. Kamu bisa kembali ke sini untuk melihat keputusannya.' : 'Hubungi admin lembaga kursus jika kamu perlu menindaklanjuti keputusan ini.'">
    <section class="card panel registration-detail" aria-label="Detail pendaftaran">
        <div class="list-heading">
            <div>
                <h2>{{ $registration->course->name }}</h2>
                <p>{{ $registration->course->code }}</p>
            </div>
            <span class="status status-{{ $registration->status }}">{{ StudentRegistration::STATUSES[$registration->status] }}</span>
        </div>
        @if ($registration->decision_note)
            <p class="preserve-text">{{ $registration->decision_note }}</p>
        @endif
    </section>
    <div class="button-group registration-actions">
        @if ($pending)
            <a class="button button-primary" href="{{ route('registration.status') }}">Periksa status</a>
        @endif
        <x-logout-trigger />
    </div>
</x-auth-page>
