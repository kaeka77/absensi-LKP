@props(['record', 'now', 'action', 'visible' => true])
@use('App\Support\Wib')
@php
    $recorded = $record->recordedTime($action);
    $reason = $record->punchLockReason($action);
    $label = $action->label();
    [$opens, $closes] = $record->punchWindow($action);
    $state = match (true) {
        $reason !== null => 'locked',
        $now->timestamp < $opens->timestamp => 'early',
        $now->timestamp > $closes->timestamp => 'expired',
        default => 'open',
    };
    $buttonId = 'punch-'.$action->value.'-'.$record->meeting_id;
@endphp
<form action="{{ route('attendance.punch', [$record->meeting, $action->value]) }}" method="post" class="punch-form" aria-labelledby="{{ $buttonId }}"
    @if (! $visible) hidden @endif
    @unless ($reason)
        data-punch data-action="{{ $action->value }}" data-label="{{ $label }}" data-state="{{ $state }}"
        data-opens="{{ $opens->timestamp }}" data-closes="{{ $closes->timestamp }}"
    @endunless>
    @csrf
    <button type="submit" @class(['button', 'button-primary', 'punch-button', 'is-recorded' => $recorded])
        aria-labelledby="{{ $buttonId }}" aria-describedby="{{ $buttonId }}-hint" @disabled($state !== 'open')>
        <x-icon :name="$recorded ? 'check' : $action->icon()" size="18" />
        <span class="punch-action-text">
            <span id="{{ $buttonId }}" data-punch-label>{{ $label }}</span>
            <small id="{{ $buttonId }}-hint" class="punch-detail">
                @if ($recorded)
                    <time datetime="{{ $recorded->toIso8601String() }}">{{ Wib::time($recorded, true) }} WIB</time>
                @elseif ($reason)
                    {{ $reason }}
                @else
                    <span data-hint="open" @if ($state !== 'open') hidden @endif>Siap absen</span>
                    <span data-hint="early" @if ($state !== 'early') hidden @endif>Dibuka {{ Wib::time($opens) }} WIB</span>
                    <span data-hint="expired" @if ($state !== 'expired') hidden @endif>Waktu habis</span>
                @endif
            </small>
        </span>
    </button>
</form>
