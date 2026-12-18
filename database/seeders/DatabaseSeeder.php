<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Meeting;
use App\Models\User;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! config('demo.enabled')) {
            return;
        }

        DB::transaction(function () {
            $accounts = [];
            foreach ([
                'student' => ['Nadia Putri', 'student@ruanghadir.test'],
                'teacher' => ['Raka Pratama', 'teacher@ruanghadir.test'],
                'admin' => ['Dini Maharani', 'admin@ruanghadir.test'],
            ] as $role => [$name, $email]) {
                $accounts[$role] = User::withTrashed()->firstOrCreate(['email' => $email], [
                    'role' => $role, 'name' => $name, 'password' => 'RuangHadir2026!',
                ]);
            }
            $student = $accounts['student'];
            $teacher = $accounts['teacher'];

            $english = Course::firstOrCreate(['code' => 'ING-A01'], ['name' => 'Bahasa Inggris Dasar']);
            $design = Course::firstOrCreate(['code' => 'DG-B02'], ['name' => 'Desain Grafis Pemula']);

            $members = collect([$student, $teacher])->reject->trashed()->pluck('id');
            $english->members()->syncWithoutDetaching($members);
            if (! $teacher->trashed()) {
                $design->members()->syncWithoutDetaching([$teacher->id]);
            }

            if ($english->meetings()->exists() || $student->trashed()) {
                return;
            }

            $now = CarbonImmutable::now()->startOfMinute();
            $today = Wib::today();
            $this->meeting($english, $now->subMinutes(7), $now->addMinutes(43));
            $this->meeting($design, $now->addMinutes(75), $now->addMinutes(135));

            foreach ([[1, 0], [2, 492], [4, null], [7, 0]] as [$days, $late]) {
                $start = $today->subDays($days)->setTime(9, 0)->utc();
                $meeting = $this->meeting($english, $start, $start->addHour());
                $record = $meeting->attendances()->where('user_id', $student->id)->firstOrFail();

                if ($late === null) {
                    $record->update(['excused_as' => 'permission']);
                    $record->requests()->create([
                        'kind' => 'permission', 'reason' => 'Ada keperluan keluarga.',
                        'status' => 'approved', 'reviewed_by' => $accounts['admin']->id,
                        'reviewed_at' => $start->subDay(), 'decision_note' => 'Izin disetujui.',
                    ]);
                } else {
                    $record->update([
                        'in_at' => $start->addSeconds($late), 'in_latitude' => -6.1753924,
                        'in_longitude' => 106.8271528, 'in_accuracy' => 18.4,
                        'out_at' => $start->addHour()->addMinutes(3), 'out_latitude' => -6.175386,
                        'out_longitude' => 106.827142, 'out_accuracy' => 20.1,
                    ]);
                }
            }

            $future = $today->addDays(2)->setTime(9, 0)->utc();
            $meeting = $this->meeting($english, $future, $future->addHour());
            $meeting->attendances()->where('user_id', $student->id)->firstOrFail()->requests()
                ->create(['kind' => 'permission', 'reason' => 'Ada janji keluarga pada jam kelas.']);
        });
    }

    private function meeting(Course $course, CarbonImmutable $start, CarbonImmutable $end): Meeting
    {
        $meeting = $course->meetings()->create(['starts_at' => $start, 'ends_at' => $end]);
        $meeting->addParticipants($course->members()->pluck('users.id'));

        return $meeting;
    }
}
