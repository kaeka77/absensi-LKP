<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Meeting;
use App\Support\PunchAction;
use App\Support\WeeklyAgenda;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function home(Request $request): View
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return app(ReportController::class)->dashboard($user);
        }

        $now = CarbonImmutable::now();
        $date = Wib::today();
        $assignedRecords = $this->records($request)->whereHas(
            'meeting.course.members',
            fn (Builder $query) => $query->whereKey($user->id),
        );
        $today = $assignedRecords
            ->whereHas('meeting', function (Builder $query) use ($date, $now) {
                $query->where(function (Builder $query) use ($date, $now) {
                    $query->where('starts_at', '>=', $date->utc())
                        ->orWhere('ends_at', '>=', $now->subMinutes(30));
                })->where('starts_at', '<', $date->addDay()->utc());
            })->get()->sortBy([
                fn (Attendance $first, Attendance $second) =>
                    $this->hasOpenPunch($second, $now) <=> $this->hasOpenPunch($first, $now),
                ['meeting.starts_at', 'asc'],
            ])->values();

        return view('home', compact('today', 'now') + WeeklyAgenda::forUser($date, $user));
    }

    public function history(Request $request): View
    {
        $now = CarbonImmutable::now();
        $records = $this->records($request)
            ->whereHas('meeting', fn (Builder $query) => $query->where('starts_at', '<', $now))
            ->orderByDesc(Meeting::select('starts_at')->whereColumn('meetings.id', 'attendances.meeting_id'))
            ->paginate(15);

        return view('history', compact('records', 'now'));
    }

    public function clock(): JsonResponse
    {
        return response()->json(['serverTime' => CarbonImmutable::now()->getPreciseTimestamp(3)])
            ->header('Cache-Control', 'no-store');
    }

    public function punch(Request $request, Meeting $meeting, PunchAction $action): JsonResponse
    {
        $location = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ]);

        $column = $action->value;
        $attendance = DB::transaction(function () use ($request, $meeting, $action, $column, $location) {
            $lockedMeeting = Meeting::query()->lockForUpdate()->findOrFail($meeting->id);
            $record = $lockedMeeting->attendances()->where('user_id', $request->user()->id)->lockForUpdate()->firstOrFail();
            $record->setRelation('meeting', $lockedMeeting);
            $now = CarbonImmutable::now();

            if ($record->getAttribute($column.'_at')) {
                return $record;
            }

            if ($reason = $record->actionError($action, $now)) {
                throw ValidationException::withMessages(['attendance' => $reason]);
            }

            $record->setAttribute($column.'_at', $now);

            foreach ($location as $field => $value) {
                $record->setAttribute($column.'_'.$field, $value);
            }

            $record->save();

            return $record;
        }, 3);

        $time = Wib::time($attendance->getAttribute($column.'_at'), true);
        $message = $action->label().' tercatat pukul '.$time.'.';
        $request->session()->flash('success', $message);

        return response()->json(['message' => $message]);
    }

    public function teaching(Request $request): View
    {
        $meetings = Meeting::query()->with('course')
            ->whereHas('attendances', fn (Builder $query) => $query->where('user_id', $request->user()->id))
            ->upcomingFirst()->paginate(15);

        return view('teaching', compact('meetings'));
    }

    public function roster(Request $request, Meeting $meeting): View
    {
        abort_unless($meeting->attendances()->where('user_id', $request->user()->id)->exists(), 403);
        $meeting->load('course');
        $now = CarbonImmutable::now();
        $records = $meeting->attendances()->visibleInRoster()->with('user')->get()
            ->each->setRelation('meeting', $meeting)->sortBy('user.name');

        return view('roster', compact('meeting', 'records', 'now'));
    }

    private function hasOpenPunch(Attendance $record, CarbonImmutable $time): bool
    {
        return $record->actionError($record->nextPunch($time), $time) === null;
    }

    private function records(Request $request): Builder
    {
        return Attendance::query()->where('user_id', $request->user()->id)->with('meeting.course');
    }
}
