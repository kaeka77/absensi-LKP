<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\Meeting;
use App\Support\Wib;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $records = $user->attendances()->with('meeting.course')
            ->whereHas('meeting', fn ($query) => $query->whereNull('cancelled_at'))
            ->get()->sortByDesc('meeting.starts_at');

        $submissions = AttendanceRequest::query()->with('attendance.meeting.course', 'reviewer')
            ->whereHas('attendance', fn ($query) => $query->where('user_id', $user->id))->latest()->paginate(12);

        return view('requests', compact('records', 'submissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'attendance_id' => ['required', 'integer'],
            'kind' => ['required', Rule::in(array_keys(AttendanceRequest::KINDS))],
            'reason' => ['required', 'string', 'max:1000'],
            'proposed_in_at' => ['nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s'],
            'proposed_out_at' => ['nullable', 'date_format:Y-m-d\TH:i,Y-m-d\TH:i:s'],
        ]);

        $record = $request->user()->attendances()->findOrFail($data['attendance_id']);

        DB::transaction(function () use ($record, $data) {
            [$meeting, $record] = $this->lockedRecord($record);

            if ($meeting->cancelled_at || $record->requests()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['attendance_id' => 'Pertemuan sudah dibatalkan atau masih memiliki pengajuan yang menunggu keputusan.']);
            }

            $correction = $data['kind'] === 'correction';
            $changes = [
                'proposed_in_at' => $correction && ! empty($data['proposed_in_at']) ? Wib::parse($data['proposed_in_at']) : null,
                'proposed_out_at' => $correction && ! empty($data['proposed_out_at']) ? Wib::parse($data['proposed_out_at']) : null,
            ];
            $submission = new AttendanceRequest([
                'kind' => $data['kind'],
                'reason' => $data['reason'],
                ...$changes,
            ]);

            $this->validateChange($record, $submission);
            $record->requests()->save($submission);
        }, 3);

        return back()->with('success', 'Pengajuan dikirim. Statusnya dapat dilihat di halaman ini.');
    }

    public function reviewQueue(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(array_keys(AttendanceRequest::STATUSES))]])['status'] ?? 'pending';
        $submissions = AttendanceRequest::query()->with('attendance.meeting.course', 'attendance.user', 'reviewer')
            ->where('status', $status)->latest()->paginate(12)->withQueryString();

        return view('admin.requests', compact('status', 'submissions'));
    }

    public function review(Request $request, AttendanceRequest $submission): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'decision_note' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $submission, $data) {
            [$meeting, $record] = $this->lockedRecord($submission->attendance);
            $current = AttendanceRequest::query()->lockForUpdate()->findOrFail($submission->id);

            if ($current->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Pengajuan ini sudah diputuskan.']);
            }

            if ($data['decision'] === 'approved') {
                if ($meeting->cancelled_at) {
                    throw ValidationException::withMessages(['decision' => 'Pertemuan sudah dibatalkan. Tolak pengajuan dan cantumkan alasannya.']);
                }

                $this->validateChange($record, $current);

                if ($current->kind === 'correction') {
                    $record->update(array_filter([
                        'corrected_in_at' => $current->proposed_in_at,
                        'corrected_out_at' => $current->proposed_out_at,
                    ]));
                } else {
                    $record->update(['excused_as' => $current->kind]);
                }
            }

            $current->update([
                'status' => $data['decision'],
                'decision_note' => $data['decision_note'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        }, 3);

        return back()->with('success', $data['decision'] === 'approved' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
    }

    private function lockedRecord(Attendance $record): array
    {
        $meeting = Meeting::query()->lockForUpdate()->findOrFail($record->meeting_id);
        $record = $meeting->attendances()->lockForUpdate()->findOrFail($record->id);
        $record->setRelation('meeting', $meeting);

        return [$meeting, $record];
    }

    private function validateChange(Attendance $record, AttendanceRequest $submission): void
    {
        if ($record->excused_as) {
            throw ValidationException::withMessages(['kind' => 'Pertemuan ini sudah memiliki izin atau sakit yang disetujui.']);
        }

        if ($submission->kind !== 'correction') {
            if ($record->entry()) {
                throw ValidationException::withMessages(['kind' => 'Pertemuan sudah memiliki absen masuk. Gunakan pengajuan koreksi.']);
            }

            return;
        }

        if (! $submission->proposed_in_at && ! $submission->proposed_out_at) {
            throw ValidationException::withMessages(['proposed_in_at' => 'Isi waktu masuk atau pulang yang ingin dikoreksi.']);
        }

        $first = $record->meeting->starts_at->setTimezone(Wib::ZONE)->startOfDay();
        $last = $record->meeting->ends_at->addMinutes(30)->setTimezone(Wib::ZONE)->endOfDay();

        foreach (['proposed_in_at', 'proposed_out_at'] as $field) {
            $time = $submission->{$field};

            if ($time && ($time < $first || $time > $last || $time->isFuture())) {
                throw ValidationException::withMessages([$field => 'Gunakan waktu yang sudah lewat pada tanggal pertemuan.']);
            }
        }

        $entry = $submission->proposed_in_at ?? $record->entry();
        $exit = $submission->proposed_out_at ?? $record->exitTime();

        if ($exit && (! $entry || $exit < $entry)) {
            throw ValidationException::withMessages(['proposed_out_at' => 'Waktu pulang harus setelah atau sama dengan waktu masuk.']);
        }
    }
}
