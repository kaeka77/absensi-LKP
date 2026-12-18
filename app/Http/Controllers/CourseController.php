<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRequest;
use App\Models\Course;
use App\Models\Meeting;
use App\Models\User;
use App\Support\MeetingHours;
use App\Support\WeeklySchedule;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        return view('admin.courses', ['courses' => Course::query()->withCount(['members', 'meetings'])
            ->orderBy('code')->paginate(15)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $course = Course::create($this->courseData($request));

        return redirect()->route('admin.courses.show', $course)->with('success', 'Kelas baru ditambahkan.');
    }

    public function show(Course $course): View
    {
        return view('admin.course', [
            'course' => $course,
            'meetings' => $course->meetings()->upcomingFirst()->paginate(12),
            'people' => User::query()->eligibleForCourse($course)->orderBy('role')->orderBy('name')->get(),
            'selectedIds' => $course->members()->pluck('users.id')->all(),
        ]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $data = $this->courseData($request, $course);
        $members = $request->validate([
            'members' => ['sometimes', 'array', 'list'],
            'members.*' => ['integer', 'distinct'],
        ])['members'] ?? [];

        DB::transaction(function () use ($course, $data, $members) {
            $locked = Course::query()->lockForUpdate()->findOrFail($course->id);
            if (User::query()->eligibleForCourse($locked)->whereKey($members)->count() !== count($members)) {
                throw ValidationException::withMessages(['members' => 'Pilih anggota yang sesuai dengan kelas ini.']);
            }

            $locked->update($data);
            $locked->members()->sync($members);

            foreach ($locked->meetings()->whereNull('cancelled_at')->where('starts_at', '>', now())->lockForUpdate()->get() as $meeting) {
                if ($meeting->hasActivity()) {
                    continue;
                }

                $meeting->attendances()->whereNotIn('user_id', $members)->delete();
                $meeting->addParticipants($members);
            }
        }, 3);

        return back()->with('success', 'Kelas dan anggota diperbarui.');
    }

    public function recurring(Request $request, Course $course, WeeklySchedule $weeklySchedule): RedirectResponse
    {
        $data = $request->validate([
            'weekdays' => ['required', 'array', 'list', 'max:7'],
            'weekdays.*' => ['required', 'integer', 'distinct', 'between:1,7'],
            ...MeetingHours::rules('weekly_'),
        ], [
            'weekdays.required' => 'Pilih minimal satu hari pertemuan.',
        ], [
            'weekdays' => 'hari pertemuan',
            'weekdays.*' => 'hari pertemuan',
            'weekly_start_time' => 'jam mulai',
            'weekly_break_start_time' => 'jam istirahat',
            'weekly_break_end_time' => 'jam selesai istirahat',
            'weekly_end_time' => 'jam pulang',
        ]);

        $weekdays = array_map(intval(...), $data['weekdays']);
        sort($weekdays);
        $weeklySchedule->replace($course, [
            'weekdays' => $weekdays,
            ...MeetingHours::fromInput($data, 'weekly_'),
        ]);

        return to_route('admin.courses.show', $course)->with('success', 'Jadwal mingguan disimpan.');
    }

    public function stopRecurring(Course $course, WeeklySchedule $weeklySchedule): RedirectResponse
    {
        $weeklySchedule->replace($course, null);

        return to_route('admin.courses.show', $course)->with('success', 'Jadwal mingguan dihentikan.');
    }

    public function addMeeting(Request $request, Course $course): RedirectResponse
    {
        $times = $this->meetingTimes($request);

        DB::transaction(function () use ($course, $times) {
            $locked = Course::query()->lockForUpdate()->findOrFail($course->id);
            $this->ensureAvailable($locked, $times['starts_at'], $times['ends_at']);
            $meeting = $locked->meetings()->create($times);
            $meeting->addParticipants($locked->members()->pluck('users.id'));
        }, 3);

        return back()->with('success', 'Pertemuan ditambahkan.');
    }

    public function editMeeting(Meeting $meeting): View
    {
        $meeting->load('course');

        return view('admin.meeting', ['meeting' => $meeting, 'editable' => ! $meeting->cancelled_at && ! $meeting->hasAttendance()]);
    }

    public function updateMeeting(Request $request, Meeting $meeting): RedirectResponse
    {
        $times = $this->meetingTimes($request);

        DB::transaction(function () use ($meeting, $times) {
            $course = Course::query()->lockForUpdate()->findOrFail($meeting->course_id);
            $locked = $this->editableMeeting($meeting);
            $this->ensureAvailable($course, $times['starts_at'], $times['ends_at'], $locked);
            $locked->fill($times);
            if ($locked->recurring_date !== null && $locked->isDirty(array_keys($times))) {
                $locked->recurring_override = true;
            }
            $locked->save();
        }, 3);

        return redirect()->route('admin.courses.show', $meeting->course_id)->with('success', 'Jadwal pertemuan diperbarui.');
    }

    public function cancelMeeting(Request $request, Meeting $meeting): RedirectResponse
    {
        DB::transaction(function () use ($request, $meeting) {
            $locked = $this->editableMeeting($meeting);
            $now = now();
            $locked->update(['cancelled_at' => $now]);

            AttendanceRequest::query()->where('status', 'pending')
                ->whereHas('attendance', fn ($query) => $query->where('meeting_id', $locked->id))
                ->update([
                    'status' => 'rejected',
                    'decision_note' => 'Pertemuan dibatalkan.',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => $now,
                ]);
        }, 3);

        return redirect()->route('admin.courses.show', $meeting->course_id)->with('success', 'Pertemuan dibatalkan.');
    }

    private function editableMeeting(Meeting $meeting): Meeting
    {
        $locked = Meeting::query()->lockForUpdate()->findOrFail($meeting->id);

        if ($locked->cancelled_at || $locked->hasAttendance()) {
            throw ValidationException::withMessages(['meeting' => 'Pertemuan ini sudah batal atau memiliki catatan absensi.']);
        }

        return $locked;
    }

    private function courseData(Request $request, ?Course $course = null): array
    {
        $code = $request->input('code');

        if (is_string($code)) {
            $request->merge(['code' => strtoupper($code)]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'alpha_dash:ascii', 'max:24', Rule::unique('courses')->ignore($course?->id)],
        ]);
    }

    private function meetingTimes(Request $request): array
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            ...MeetingHours::rules(),
        ]);

        return MeetingHours::onDate($data['date'], $data);
    }

    private function ensureAvailable(Course $course, CarbonImmutable $start, CarbonImmutable $end, ?Meeting $except = null): void
    {
        $query = $course->meetings()->overlapping($start, $end);

        if ($except) {
            $query->whereKeyNot($except->id);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages(['start_time' => 'Jadwal berbenturan dengan pertemuan pada '.Wib::date($start).'.']);
        }
    }

}
