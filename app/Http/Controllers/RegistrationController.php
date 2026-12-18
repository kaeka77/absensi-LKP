<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\StudentRegistration;
use App\Models\User;
use App\Support\AccountRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('registration.create', ['courses' => Course::query()->orderBy('name')->orderBy('code')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(AccountRules::identity() + [
            'password' => AccountRules::password(),
            'course_id' => ['required', 'integer', 'exists:courses,id'],
        ]);

        try {
            $student = DB::transaction(function () use ($data) {
                $student = User::create([
                    'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
                    'role' => 'student', 'active' => false,
                ]);
                $student->registration()->create(['course_id' => $data['course_id']]);

                return $student;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (User::where('email', $data['email'])->exists()) {
                throw ValidationException::withMessages(['email' => 'Email sudah digunakan. Silakan masuk ke akunmu.']);
            }

            throw $exception;
        }

        Auth::login($student);
        $request->session()->regenerate();

        return redirect()->route('registration.status');
    }

    public function status(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->active) {
            return redirect()->route('home');
        }

        if (! $user->hasUnapprovedRegistration()) {
            return redirect()->route('home');
        }

        return view('registration.status', ['registration' => $user->registration->load('course')]);
    }

    public function index(Request $request): View
    {
        $status = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(StudentRegistration::STATUSES))],
        ])['status'] ?? 'pending';

        $registrations = StudentRegistration::query()->with(['user', 'course', 'reviewer'])
            ->where('status', $status)
            ->when($status === 'pending', fn ($query) => $query->whereHas('user', fn ($user) => $user->whereNull('users.deleted_at')))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.registrations', compact('status', 'registrations'));
    }

    public function review(Request $request, StudentRegistration $registration): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'decision_note' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $registration, $data) {
            // Order matches class roster and schedule edits.
            $course = Course::query()->lockForUpdate()->findOrFail($registration->course_id);
            $current = StudentRegistration::query()->lockForUpdate()->findOrFail($registration->id);

            if ($current->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Pendaftaran ini sudah diputuskan.']);
            }

            $student = User::query()->lockForUpdate()->findOrFail($current->user_id);

            if ($data['decision'] === 'approved') {
                $course->members()->syncWithoutDetaching([$student->id]);
                $course->addParticipantToOpenMeetings($student);
                $student->update(['active' => true]);
            }

            $current->update([
                'status' => $data['decision'],
                'decision_note' => $data['decision_note'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        }, 3);

        return back()->with('success', $data['decision'] === 'approved'
            ? 'Pendaftaran disetujui. Siswa sudah masuk ke kelas pilihannya.'
            : 'Pendaftaran ditolak.');
    }
}
