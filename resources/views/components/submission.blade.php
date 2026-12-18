@props(['submission', 'admin' => false])
@use('App\Models\AttendanceRequest')
@use('App\Support\Wib')
@php($meeting = $submission->attendance->meeting)
<article class="submission">
    <div class="list-heading">
        <div>
            <h3>{{ AttendanceRequest::KINDS[$submission->kind] }} · {{ $meeting->course->name }}</h3>
            <p>@if ($admin){{ $submission->attendance->user->name }} · @endif{{ Wib::date($meeting->starts_at, 'd M Y, H.i') }} WIB</p>
        </div>
        <span class="status status-{{ $submission->status }}">{{ AttendanceRequest::STATUSES[$submission->status] }}</span>
    </div>
    <p class="preserve-text">{{ $submission->reason }}</p>
    @if ($submission->proposed_in_at || $submission->proposed_out_at)
        <dl class="detail-list compact">
            @if ($submission->proposed_in_at)<div><dt>Usulan masuk</dt><dd>{{ Wib::date($submission->proposed_in_at, 'd M Y, H.i.s') }} WIB</dd></div>@endif
            @if ($submission->proposed_out_at)<div><dt>Usulan pulang</dt><dd>{{ Wib::date($submission->proposed_out_at, 'd M Y, H.i.s') }} WIB</dd></div>@endif
        </dl>
    @endif
    @if ($submission->decision_note)
        <div class="decision-note">
            <strong>{{ $submission->reviewer->name }} · {{ Wib::date($submission->reviewed_at, 'd M Y, H.i') }} WIB</strong>
            <p class="preserve-text">{{ $submission->decision_note }}</p>
        </div>
    @endif
    {{ $slot }}
</article>
