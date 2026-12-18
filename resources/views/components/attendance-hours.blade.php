@props(['meeting' => null, 'record' => null])
@use('App\Support\PunchAction')
@use('App\Support\Wib')
<dl class="meeting-times" aria-label="Jam terjadwal dalam WIB">
    @foreach (PunchAction::cases() as $action)
        @php
            $planned = $meeting?->scheduledTime($action);
            $actual = $record?->recordedTime($action);
        @endphp
        <div @class(['meeting-time', 'meeting-time-recorded' => $actual])>
            <dt>{{ $action->scheduleLabel() }}</dt>
            <dd>
                @if ($planned)
                    <time datetime="{{ $planned->toIso8601String() }}">{{ Wib::time($planned) }}</time>
                @else
                    <span aria-hidden="true">—</span><span class="sr-only">Tidak dijadwalkan</span>
                @endif
            </dd>
            @if ($actual)
                <dd class="meeting-time-actual">Tercatat <time datetime="{{ $actual->toIso8601String() }}">{{ Wib::time($actual) }}</time></dd>
            @endif
        </div>
    @endforeach
</dl>
