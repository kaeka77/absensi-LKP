@props(['record', 'now'])
@use('App\Support\PunchAction')
@php
    $meeting = $record->meeting;
    $actions = array_filter($record->remainingPunches(), fn (PunchAction $action) => $action !== PunchAction::Exit);
    if ($actions === []) {
        $actions = [match (true) {
            $record->resume_at !== null => PunchAction::Resume,
            $record->break_at !== null => PunchAction::Break,
            default => PunchAction::Entry,
        }];
    }
    $nextAction = $record->nextPunch($now);
    $visibleAction = $nextAction === PunchAction::Exit ? $actions[array_key_last($actions)] : $nextAction;
@endphp
<article class="card meeting-card">
    <div class="meeting-head">
        <span class="course-icon course-icon-large"><x-icon name="calendar" size="21" /></span>
        <div class="meeting-info">
            <h3>{{ $meeting->course->name }}</h3>
            <p>{{ $meeting->course->code }} · WIB</p>
        </div>
        <div data-meeting-status><x-record-status :record="$record" :now="$now" /></div>
    </div>
    <x-attendance-hours :meeting="$meeting" :record="$record" />
    <div class="punch-actions">
        <div class="punch-column" data-punch-flow>
            @foreach ($actions as $action)
                <x-punch-form :record="$record" :now="$now" :action="$action" :visible="$action === $visibleAction" />
            @endforeach
        </div>
        <div class="punch-column" data-punch-flow>
            <x-punch-form :record="$record" :now="$now" :action="PunchAction::Exit" />
        </div>
        <div class="punch-feedback" role="alert" hidden></div>
    </div>
    @if (! $meeting->cancelled_at && ! $record->excused_as && ! $record->exitTime())
        <p class="punch-note"><x-icon name="pin" size="15" /> Lokasi dicatat saat absen.</p>
    @endif
</article>
