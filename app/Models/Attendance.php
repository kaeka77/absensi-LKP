<?php

namespace App\Models;

use App\Support\PunchAction;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    protected $guarded = ['id'];

    public const ENTRY_EARLY_MINUTES = 15;

    public const LABELS = [
        'upcoming' => 'Belum absen',
        'present' => 'Hadir',
        'late' => 'Terlambat',
        'permission' => 'Izin',
        'sick' => 'Sakit',
        'absent' => 'Alpa',
        'cancelled' => 'Dibatalkan',
    ];

    protected function casts(): array
    {
        return [
            'in_at' => 'immutable_datetime',
            'break_at' => 'immutable_datetime',
            'resume_at' => 'immutable_datetime',
            'out_at' => 'immutable_datetime',
            'corrected_in_at' => 'immutable_datetime',
            'corrected_out_at' => 'immutable_datetime',
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function scopeRecorded(Builder $query): Builder
    {
        return $query->where(fn (Builder $record) => $record
            ->whereNotNull('in_at')->orWhereNotNull('out_at')
            ->orWhereNotNull('break_at')->orWhereNotNull('resume_at')
            ->orWhereNotNull('corrected_in_at')->orWhereNotNull('corrected_out_at')
            ->orWhereNotNull('excused_as'));
    }

    public function scopeVisibleInRoster(Builder $query): Builder
    {
        return $query->where(fn (Builder $record) => $record->recorded()
            ->orWhereHas('requests')
            ->orWhereHas('user', fn (Builder $user) => $user
                ->whereNull('users.deleted_at')
                ->orWhere('users.deleted_at', '>', Meeting::select('starts_at')
                    ->whereColumn('meetings.id', 'attendances.meeting_id'))));
    }

    public function requests(): HasMany
    {
        return $this->hasMany(AttendanceRequest::class);
    }

    public function entry(): ?CarbonImmutable
    {
        return $this->corrected_in_at ?? $this->in_at;
    }

    public function exitTime(): ?CarbonImmutable
    {
        return $this->corrected_out_at ?? $this->out_at;
    }

    public function recordedTime(PunchAction $action): ?CarbonImmutable
    {
        return match ($action) {
            PunchAction::Entry => $this->entry(),
            PunchAction::Break => $this->break_at,
            PunchAction::Resume => $this->resume_at,
            PunchAction::Exit => $this->exitTime(),
        };
    }

    public function lateSeconds(): int
    {
        return $this->entry()
            ? max(0, $this->entry()->timestamp - $this->meeting->starts_at->timestamp)
            : 0;
    }

    public function lateLabel(): string
    {
        return intdiv($this->lateSeconds(), 60).' menit '.($this->lateSeconds() % 60).' detik';
    }

    public function status(CarbonInterface $now): string
    {
        return match (true) {
            (bool) $this->meeting->cancelled_at => 'cancelled',
            (bool) $this->excused_as => $this->excused_as,
            $this->lateSeconds() >= 60 => 'late',
            (bool) $this->entry() => 'present',
            $now->timestamp >= $this->meeting->ends_at->timestamp => 'absent',
            default => 'upcoming',
        };
    }

    public function missingExit(CarbonInterface $now): bool
    {
        return ! $this->meeting->cancelled_at && $this->entry() && ! $this->exitTime()
            && $now->timestamp > $this->meeting->ends_at->addMinutes(30)->timestamp;
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    public function punchWindow(PunchAction $action): array
    {
        $end = $this->meeting->ends_at;

        return match ($action) {
            PunchAction::Entry => [$this->meeting->starts_at->subMinutes(self::ENTRY_EARLY_MINUTES), $end->subSecond()],
            PunchAction::Break => [$this->meeting->break_starts_at, $this->meeting->break_ends_at->subSecond()],
            PunchAction::Resume => [$this->meeting->break_ends_at, $end->subSecond()],
            PunchAction::Exit => [$end->addSecond(), $end->addMinutes(30)],
        };
    }

    /** @return list<PunchAction> */
    public function remainingPunches(): array
    {
        if (! $this->entry()) {
            return [PunchAction::Entry];
        }

        if (! $this->meeting->hasBreak() || $this->exitTime()) {
            return [PunchAction::Exit];
        }

        $actions = [];
        if (! $this->break_at && ! $this->resume_at) {
            $actions[] = PunchAction::Break;
        }
        if (! $this->resume_at) {
            $actions[] = PunchAction::Resume;
        }
        $actions[] = PunchAction::Exit;

        return $actions;
    }

    public function nextPunch(CarbonInterface $now): PunchAction
    {
        $actions = $this->remainingPunches();
        foreach ($actions as $action) {
            [, $closes] = $this->punchWindow($action);
            if ($now->timestamp <= $closes->timestamp) {
                return $action;
            }
        }

        return $actions[array_key_last($actions)];
    }

    public function punchLockReason(PunchAction $action): ?string
    {
        return match (true) {
            (bool) $this->meeting->cancelled_at => 'Pertemuan ini dibatalkan.',
            (bool) $this->excused_as => 'Izin atau sakit untuk pertemuan ini sudah disetujui.',
            (bool) $this->recordedTime($action) => $action->label().' sudah tercatat.',
            $action !== PunchAction::Entry && ! $this->entry() => 'Hadir dulu.',
            $action->isBreak() && ! $this->meeting->hasBreak() => 'Pertemuan ini tidak memiliki jadwal istirahat.',
            (bool) $this->exitTime() => 'Pulang sudah tercatat.',
            default => null,
        };
    }

    public function actionError(PunchAction $action, CarbonInterface $now): ?string
    {
        if ($reason = $this->punchLockReason($action)) {
            return $reason;
        }

        [$opens, $closes] = $this->punchWindow($action);
        $time = $now->timestamp;

        return match (true) {
            $time < $opens->timestamp => 'Absen tahap '.mb_strtolower($action->label()).' belum dibuka.',
            $time > $closes->timestamp => 'Waktu absen tahap '.mb_strtolower($action->label()).' sudah habis.',
            default => null,
        };
    }
}
