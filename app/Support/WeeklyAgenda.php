<?php

namespace App\Support;

use App\Models\Meeting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class WeeklyAgenda
{
    /** @return array{weekStart: CarbonImmutable, week: Collection<string, Collection<int, Meeting>>} */
    public static function forUser(CarbonImmutable $day, User $user): array
    {
        $weekStart = $day->startOfWeek(CarbonImmutable::MONDAY);
        $meetings = Meeting::query()->with('course')
            ->where('starts_at', '>=', $weekStart->utc())
            ->where('starts_at', '<', $weekStart->addWeek()->utc())
            ->orderBy('starts_at');

        if ($user->role !== 'admin') {
            $meetings->whereHas('course.members', fn (Builder $query) => $query->whereKey($user->id))
                ->whereHas('attendances', fn (Builder $query) => $query->where('user_id', $user->id));
        }

        $week = $meetings->get()->groupBy(fn (Meeting $meeting) => Wib::date($meeting->starts_at, 'Y-m-d'));

        return compact('weekStart', 'week');
    }
}
