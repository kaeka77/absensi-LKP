@props(['account'])
@use('App\Models\StudentRegistration')
@php
    [$state, $label] = match (true) {
        $account->hasUnapprovedRegistration() => [
            $account->registration->status,
            StudentRegistration::STATUSES[$account->registration->status],
        ],
        $account->active => ['approved', 'Aktif'],
        default => ['cancelled', 'Nonaktif'],
    };
@endphp
<span class="status status-{{ $state }}">{{ $label }}</span>
