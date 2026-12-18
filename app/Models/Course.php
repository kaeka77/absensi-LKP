<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $fillable = ['name', 'code'];

    protected function casts(): array
    {
        return ['weekly_schedule' => 'array'];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class);
    }

    public function addParticipantToOpenMeetings(User $user): void
    {
        $meetings = $this->meetings()->whereNull('cancelled_at')
            ->where('ends_at', '>', now())->lockForUpdate()->get();

        foreach ($meetings as $meeting) {
            $meeting->addParticipants([$user->id]);
        }
    }
}
