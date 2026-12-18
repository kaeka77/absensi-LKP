@use('App\Models\AttendanceRequest')
<x-layout title="Pengajuan">
    <x-page-heading title="Kelola pengajuan" description="Tinjau izin, sakit, dan koreksi absensi siswa serta pengajar." />
    <nav class="tabs" aria-label="Status pengajuan">
        @foreach (AttendanceRequest::STATUSES as $key => $label)
            <a href="{{ route('admin.requests.index', ['status' => $key]) }}" @class(['tab', 'current' => $status === $key])
                @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <section class="card panel">
        @forelse ($submissions as $submission)
            <x-submission :submission="$submission" admin>
                @if ($submission->status === 'pending')
                    <form method="post" action="{{ route('admin.requests.review', $submission) }}" class="form-stack review-form">
                        @csrf
                        <label>Catatan keputusan
                            <textarea name="decision_note" rows="2" maxlength="1000" required></textarea>
                        </label>
                        <div class="button-group">
                            <button type="submit" class="button button-primary" name="decision" value="approved">Setujui</button>
                            <button type="submit" class="button button-danger" name="decision" value="rejected">Tolak</button>
                        </div>
                    </form>
                @endif
            </x-submission>
        @empty
            <div class="empty"><span class="empty-icon"><x-icon name="request" /></span><strong>Belum ada pengajuan dengan status ini</strong></div>
        @endforelse
        <x-pager :paginator="$submissions" />
    </section>
</x-layout>
