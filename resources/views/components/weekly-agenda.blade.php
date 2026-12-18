@props(['days', 'start'])
@use('App\Support\Wib')

<section class="dashboard-panel" aria-labelledby="week-heading">
    <div class="section-heading">
        <div>
            <h2 id="week-heading" class="agenda-heading" tabindex="-1">Jadwal minggu ini</h2>
            <p class="muted">{{ Wib::date($start, 'd M') }} – {{ Wib::date($start->addDays(6)) }}</p>
        </div>
    </div>

    <div class="card dashboard-list">
        @forelse ($days as $day => $meetings)
            <div class="agenda-day">
                <h3><time datetime="{{ $day }}">{{ Wib::date($meetings->first()->starts_at, 'l, d M') }}</time></h3>
                <ul class="agenda-meetings" role="list">
                    @foreach ($meetings as $meeting)
                        <li class="agenda-meeting">
                            <strong>{{ $meeting->course->name }}</strong>
                            <span class="agenda-hours">
                                <time datetime="{{ $meeting->starts_at->toIso8601String() }}">{{ Wib::time($meeting->starts_at) }}</time>–<time datetime="{{ $meeting->ends_at->toIso8601String() }}">{{ Wib::time($meeting->ends_at) }}</time> WIB
                            </span>
                            @if ($meeting->cancelled_at)<span class="status status-cancelled">Dibatalkan</span>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <div class="empty compact"><strong>Belum ada jadwal minggu ini</strong></div>
        @endforelse
    </div>
</section>
