<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLES = ['student' => 'Siswa', 'teacher' => 'Pengajar', 'admin' => 'Admin'];

    protected $attributes = ['active' => true, 'role' => 'student'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function registration(): HasOne
    {
        return $this->hasOne(StudentRegistration::class);
    }

    public function hasUnapprovedRegistration(): bool
    {
        return $this->registration !== null && $this->registration->status !== 'approved';
    }

    public function scopeEligibleForCourse(Builder $query, Course $course): Builder
    {
        return $query->whereIn('role', ['student', 'teacher'])
            ->where(function (Builder $query) use ($course) {
                $query->doesntHave('registration')
                    ->orWhereHas('registration', fn (Builder $registration) => $registration
                        ->where('status', 'approved')->where('course_id', $course->id));
            });
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role];
    }
}
