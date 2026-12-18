@props(['record', 'now'])
@php
    $state = $record->status($now);
    $label = \App\Models\Attendance::LABELS[$state];
@endphp
<div class="record-status">
    <span class="status status-{{ $state }}">{{ $label }}</span>
    @if ($state === 'late')<small>{{ $record->lateLabel() }}</small>@endif
    @if ($record->missingExit($now))<small data-missing-exit>Belum absen pulang</small>@endif
</div>
