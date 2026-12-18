<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\Course;
use App\Models\Meeting;
use App\Models\User;
use App\Support\WeeklyAgenda;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function dashboard(User $user): View
    {
        $now = CarbonImmutable::now();
        $day = Wib::today();
        $meetings = Meeting::query()->with(['course', 'attendances' => fn ($query) => $query->visibleInRoster()])
            ->whereNull('cancelled_at')
            ->where('starts_at', '>=', $day->utc())->where('starts_at', '<', $day->addDay()->utc())
            ->orderBy('starts_at')->get();

        $counts = $meetings->flatMap(fn (Meeting $meeting) => $meeting->attendances->each->setRelation('meeting', $meeting))
            ->countBy(fn (Attendance $record) => $record->status($now));

        $pending = AttendanceRequest::query()->where('status', 'pending')->count();

        return view('admin.dashboard', compact('now', 'meetings', 'counts', 'pending') + WeeklyAgenda::forUser($day, $user));
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $records = $this->report($filters)->paginate(20)->withQueryString();
        $courses = Course::query()->orderBy('name')->get();
        $now = CarbonImmutable::now();

        return view('admin.reports', compact('records', 'courses', 'filters', 'now'));
    }

    public function show(Attendance $attendance): View
    {
        $attendance->load('meeting.course', 'user', 'requests.reviewer');
        $now = CarbonImmutable::now();

        return view('admin.report-detail', compact('attendance', 'now'));
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->report($this->filters($request));
        $now = CarbonImmutable::now();

        return response()->streamDownload(function () use ($query, $now) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Tanggal (WIB)', 'Kelas', 'Nama', 'Peran', 'Masuk', 'Pulang', 'Status', 'Keterlambatan', 'Keterangan', 'Istirahat', 'Selesai istirahat'], escape: '');

            foreach ($query->lazy(250) as $record) {
                $status = $record->status($now);
                fputcsv($stream, [
                    Wib::date($record->meeting->starts_at, 'Y-m-d'),
                    $this->csvText($record->meeting->course->name),
                    $this->csvText($record->user->name),
                    $record->user->roleLabel(),
                    $record->entry() ? Wib::date($record->entry(), 'H:i:s') : '',
                    $record->exitTime() ? Wib::date($record->exitTime(), 'H:i:s') : '',
                    Attendance::LABELS[$status],
                    $status === 'late' ? $record->lateLabel() : '',
                    $record->missingExit($now) ? 'Belum absen pulang' : '',
                    $record->break_at ? Wib::date($record->break_at, 'H:i:s') : '',
                    $record->resume_at ? Wib::date($record->resume_at, 'H:i:s') : '',
                ], escape: '');
            }

            fclose($stream);
        }, 'rekap-absensi-'.Wib::today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'course' => ['nullable', 'integer', 'exists:courses,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), ['after_or_equal:from'])],
            'name' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(['student', 'teacher'])],
        ]);
    }

    private function report(array $filters): Builder
    {
        return Attendance::query()->visibleInRoster()->with('meeting.course', 'user')
            ->whereHas('meeting', function (Builder $query) use ($filters) {
                $query->whereNull('cancelled_at')
                    ->when($filters['course'] ?? null, fn (Builder $query, $course) => $query->where('course_id', $course))
                    ->when($filters['from'] ?? null, fn (Builder $query, $from) => $query->where('starts_at', '>=', Wib::parse($from)))
                    ->when($filters['until'] ?? null, fn (Builder $query, $until) => $query->where('starts_at', '<', Wib::parse($until)->addDay()));
            })
            ->whereHas('user', function (Builder $query) use ($filters) {
                $query->when($filters['name'] ?? null, fn (Builder $query, $name) => $query->whereLike('name', '%'.$name.'%'))
                    ->when($filters['role'] ?? null, fn (Builder $query, $role) => $query->where('role', $role));
            })
            ->orderByDesc(Meeting::select('starts_at')->whereColumn('meetings.id', 'attendances.meeting_id'))
            ->orderBy('id');
    }

    private function csvText(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/u', $value) ? "'".$value : $value;
    }
}
