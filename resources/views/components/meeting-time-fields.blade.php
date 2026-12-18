@props(['meeting' => null, 'schedule' => null, 'prefix' => ''])
@use('App\Support\MeetingHours')
@use('App\Support\Wib')
<fieldset class="schedule-days" aria-describedby="{{ $prefix }}meeting-times-hint">
    <legend>Jam pertemuan (WIB)</legend>
    <div class="form-columns">
        @foreach ([
            'start_time' => 'Jam masuk', 'break_start_time' => 'Jam istirahat',
            'break_end_time' => 'Jam selesai istirahat', 'end_time' => 'Jam pulang',
        ] as $key => $label)
            @php
                $name = $prefix.$key;
                $time = $meeting?->{MeetingHours::COLUMNS[$key]};
            @endphp
            <x-field :name="$name" :label="$label" type="time"
                :value="old($name, $schedule[$key] ?? ($time ? Wib::date($time, 'H:i') : ''))"
                :required="in_array($key, ['start_time', 'end_time'], true)" />
        @endforeach
    </div>
    <p class="field-hint" id="{{ $prefix }}meeting-times-hint">Isi kedua jam istirahat untuk memakai empat tahap absensi.</p>
</fieldset>
