<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Course;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class WeeklySchedule
{
    public const DAYS = [
        1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu',
    ];

    private const WEEKS_AHEAD = 4;

    public function replace(Course $course, ?array $schedule): void
    {
        DB::transaction(function () use ($course, $schedule) {
            $locked = Course::query()->lockForUpdate()->findOrFail($course->id);
            $now = CarbonImmutable::now(Wib::ZONE);

            if ($locked->weekly_schedule != $schedule) {
                $this->removeSupersededMeetings($locked, $schedule, $now);
                $locked->weekly_schedule = $schedule;
                $locked->weekly_schedule_through = null;
                $locked->save();
            }

            $this->extend($locked, $now);
        }, 3);
    }

    public function extendAll(): void
    {
        $now = CarbonImmutable::now(Wib::ZONE);
        $through = $now->addWeeks(self::WEEKS_AHEAD)->toDateString();

        Course::query()->select('id')->whereNotNull('weekly_schedule')
            ->where(fn ($query) => $query->whereNull('weekly_schedule_through')->orWhere('weekly_schedule_through', '<', $through))
            ->eachById(function (Course $course) {
                DB::transaction(function () use ($course) {
                    $locked = Course::query()->lockForUpdate()->find($course->id);
                    if ($locked) {
                        $this->extend($locked, CarbonImmutable::now(Wib::ZONE));
                    }
                }, 3);
            });
    }

    private function removeSupersededMeetings(Course $course, ?array $schedule, CarbonImmutable $now): void
    {
        $previous = $course->weekly_schedule;
        if ($previous === null) {
            return;
        }

        $keepDays = $schedule && MeetingHours::fromInput($previous) === MeetingHours::fromInput($schedule)
            ? $schedule['weekdays']
            : [];

        $upcoming = $course->meetings()->whereNotNull('recurring_date')
            ->where('recurring_override', false)->whereNull('cancelled_at')
            ->where('starts_at', '>', $now->addMinutes(Attendance::ENTRY_EARLY_MINUTES)->utc())
            ->lockForUpdate()->get();

        foreach ($upcoming as $meeting) {
            $weekday = CarbonImmutable::parse($meeting->recurring_date, Wib::ZONE)->dayOfWeekIso;
            if (in_array($weekday, $keepDays, true) || $meeting->hasActivity()) {
                continue;
            }

            $meeting->attendances()->delete();
            $meeting->delete();
        }
    }

    private function extend(Course $course, CarbonImmutable $now): void
    {
        $schedule = $course->weekly_schedule;
        $through = $now->startOfDay()->addWeeks(self::WEEKS_AHEAD);
        $previouslyGenerated = $course->weekly_schedule_through;
        if ($schedule === null || ($previouslyGenerated !== null && $previouslyGenerated >= $through->toDateString())) {
            return;
        }

        $first = $now->startOfDay();
        if ($previouslyGenerated !== null && $previouslyGenerated >= $first->toDateString()) {
            $first = CarbonImmutable::parse($previouslyGenerated, Wib::ZONE)->addDay();
        }

        $members = $course->members()->pluck('users.id');
        for ($day = $first; $day <= $through; $day = $day->addDay()) {
            if (! in_array($day->dayOfWeekIso, $schedule['weekdays'], true)) {
                continue;
            }

            $date = $day->toDateString();
            $times = MeetingHours::onDate($date, $schedule);
            if ($times['starts_at']->isBefore($now) || $course->meetings()->where('recurring_date', $date)->exists()
                || $course->meetings()->overlapping($times['starts_at'], $times['ends_at'])->exists()) {
                continue;
            }

            $meeting = $course->meetings()->create(['recurring_date' => $date, ...$times]);
            $meeting->addParticipants($members);
        }

        $course->weekly_schedule_through = $through->toDateString();
        $course->save();
    }
}
