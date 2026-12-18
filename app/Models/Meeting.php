<?php

namespace App\Models;

use App\Support\PunchAction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meeting extends Model
{
    protected $fillable = ['starts_at', 'break_starts_at', 'break_ends_at', 'ends_at', 'cancelled_at', 'recurring_date', 'recurring_override'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'break_starts_at' => 'immutable_datetime',
            'break_ends_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'recurring_override' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function scopeOverlapping(Builder $query, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $query->where(fn (Builder $meeting) => $meeting->where('starts_at', $start)
            ->orWhere(fn (Builder $active) => $active->whereNull('cancelled_at')
                ->where('starts_at', '<', $end)->where('ends_at', '>', $start)));
    }

    public function scopeUpcomingFirst(Builder $query): Builder
    {
        $now = CarbonImmutable::now('UTC');

        return $query->orderByRaw('CASE WHEN ends_at >= ? THEN 0 ELSE 1 END', [$now])
            ->orderByRaw('CASE WHEN ends_at >= ? THEN starts_at END', [$now])
            ->latest('starts_at');
    }

    public function addParticipants(iterable $ids): void
    {
        foreach ($ids as $id) {
            $this->attendances()->firstOrCreate(['user_id' => $id]);
        }
    }

    public function hasAttendance(): bool
    {
        return $this->attendances()->recorded()->exists();
    }

    public function hasBreak(): bool
    {
        return $this->break_starts_at !== null && $this->break_ends_at !== null;
    }

    public function scheduledTime(PunchAction $action): ?CarbonImmutable
    {
        return match ($action) {
            PunchAction::Entry => $this->starts_at,
            PunchAction::Break => $this->break_starts_at,
            PunchAction::Resume => $this->break_ends_at,
            PunchAction::Exit => $this->ends_at,
        };
    }

    public function hasActivity(): bool
    {
        return $this->hasAttendance() || $this->attendances()->whereHas('requests')->exists();
    }
}
