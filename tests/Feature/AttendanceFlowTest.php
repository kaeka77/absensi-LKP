<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\Course;
use App\Models\Meeting;
use App\Models\User;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceFlowTest extends TestCase
{
    use RefreshDatabase;

    private const GPS = ['latitude' => -6.1753924, 'longitude' => 106.8271528, 'accuracy' => 15.5];

    public function test_all_roles_can_sign_in_and_view_their_pages(): void
    {
        [$course, $meeting, $student, $teacher, $admin] = $this->sample();
        $this->travelTo($meeting->starts_at);

        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke akun');
        $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->get('/')->assertOk()->assertSee('Absensi hari ini')->assertSee($course->name);
        $this->get(route('clock'))->assertOk()->assertJsonStructure(['serverTime']);
        $this->get(route('history'))->assertOk();
        $this->get(route('requests.index'))->assertOk();
        $this->get(route('admin.reports.index'))->assertForbidden();
        $this->get(route('teaching.roster', $meeting))->assertForbidden();

        $this->actingAs($teacher)->get('/')->assertOk()->assertSee($course->name);
        $this->get(route('teaching'))->assertOk();
        $this->get(route('teaching.roster', $meeting))->assertOk()->assertSee($student->name);

        $otherCourse = Course::create(['name' => 'Kelas lain', 'code' => 'X']);
        $other = $otherCourse->meetings()->create(['starts_at' => $meeting->starts_at, 'ends_at' => $meeting->ends_at]);
        $this->get(route('teaching.roster', $other))->assertForbidden();
        $this->get('/')->assertOk()->assertSee('id="week-heading"', false)->assertDontSee($otherCourse->name);

        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Ringkasan absensi')
            ->assertSee('id="week-heading"', false)
            ->assertViewHas('week', fn ($week) => $week->flatten(1)->pluck('course_id')->contains($otherCourse->id));
        $this->get(route('admin.accounts.index'))->assertOk();
        $this->get(route('admin.courses.index'))->assertOk();
        $this->get(route('admin.courses.show', $course))->assertOk();
        $this->get(route('admin.meetings.edit', $meeting))->assertOk();
        $this->get(route('admin.requests.index'))->assertOk();
        $this->get(route('admin.reports.index'))->assertOk();
        $this->get(route('admin.reports.show', $this->record($meeting, $student)))->assertOk();
    }

    public function test_home_shows_todays_hours_and_next_action_for_assigned_classes(): void
    {
        [$course, $meeting, $student] = $this->sample();
        $this->travelTo($meeting->starts_at->addSecond());

        $formerCourse = Course::create(['name' => 'Kelas Sebelumnya', 'code' => 'LAMA']);
        $former = $formerCourse->meetings()->create([
            'starts_at' => $meeting->starts_at->subHour(), 'ends_at' => $meeting->starts_at->subSecond(),
        ]);
        $former->attendances()->create([
            'user_id' => $student->id, 'in_at' => $former->starts_at, 'out_at' => $former->ends_at->addSecond(),
        ]);

        $this->actingAs($student)->get(route('home'))->assertOk()
            ->assertSee($course->name)->assertDontSee($formerCourse->name)
            ->assertSee('Jam masuk')->assertSee('Jam istirahat')->assertSee('Jam selesai istirahat')->assertSee('Jam pulang')
            ->assertSee('data-action="in"', false)
            ->assertSee('id="punch-out-'.$meeting->id.'" data-punch-label>Pulang', false)
            ->assertDontSee('data-action="out"', false);
        $this->get(route('history'))->assertOk()->assertSee($formerCourse->name);
    }

    public function test_home_lists_assigned_meetings_in_the_current_wib_week(): void
    {
        [$course, $today, $student] = $this->sample();
        $this->travelTo($today->starts_at);

        $meetings = [];
        foreach ([
            'sunday' => '2026-11-29 23:00',
            'previous' => '2026-11-22 23:00',
            'next' => '2026-11-30 00:00',
            'monday' => '2026-11-23 00:00',
            'unassigned' => '2026-11-25 08:00',
        ] as $key => $date) {
            $start = Wib::parse($date);
            $meetings[$key] = $course->meetings()->create(['starts_at' => $start, 'ends_at' => $start->addHour()]);
            if ($key !== 'unassigned') {
                $meetings[$key]->addParticipants([$student->id]);
            }
        }
        $meetings['sunday']->update(['cancelled_at' => now()]);

        $this->actingAs($student)->get(route('home'))->assertOk()
            ->assertViewHas('week', fn ($week) => $week->flatten(1)->pluck('id')->all() === [
                $meetings['monday']->id, $today->id, $meetings['sunday']->id,
            ])
            ->assertSeeInOrder(['Jadwal hari ini', 'Jadwal minggu ini', 'Minggu, 29 Nov', 'Dibatalkan', 'Lihat riwayat selengkapnya']);
    }

    public function test_entry_window_location_requirement_and_exact_lateness(): void
    {
        [, $meeting, $student, $teacher] = $this->sample();
        $studentPunch = route('attendance.punch', [$meeting, 'in']);

        $this->actingAs($student);
        $this->travelTo($meeting->starts_at->subMinutes(15)->subSecond());
        $this->postJson($studentPunch, self::GPS)->assertUnprocessable()->assertJsonValidationErrors('attendance');
        $this->travelTo($meeting->starts_at->subMinutes(15));
        $this->postJson($studentPunch, [])->assertUnprocessable()->assertJsonValidationErrors(['latitude', 'longitude', 'accuracy']);

        $this->travelTo($meeting->starts_at->addSeconds(59));
        $this->postJson($studentPunch, self::GPS)->assertOk();
        $studentRecord = $this->record($meeting, $student);
        $this->assertSame('present', $studentRecord->status(CarbonImmutable::now()));

        $this->travelTo($meeting->starts_at->addMinute());
        $this->postJson($studentPunch, array_replace(self::GPS, ['latitude' => 0]))->assertOk();
        $this->assertEquals(self::GPS['latitude'], $studentRecord->fresh()->in_latitude);

        $this->actingAs($teacher)->postJson($studentPunch, self::GPS)->assertOk();
        $teacherRecord = $this->record($meeting, $teacher);
        $this->assertSame('late', $teacherRecord->status(CarbonImmutable::now()));
        $this->assertSame('1 menit 0 detik', $teacherRecord->lateLabel());

        $other = User::factory()->create();
        $meeting->attendances()->create(['user_id' => $other->id]);
        $this->travelTo($meeting->ends_at);
        $this->actingAs($other)->postJson($studentPunch, self::GPS)
            ->assertUnprocessable()->assertJsonValidationErrors('attendance');
        $this->assertSame('absent', $this->record($meeting, $other)->status(CarbonImmutable::now()));
    }

    public function test_exit_accepts_a_fresh_location_within_the_window_and_flags_missed_exit(): void
    {
        [, $meeting, $student, $teacher] = $this->sample();
        $lateStudent = User::factory()->create();
        $meeting->attendances()->create(['user_id' => $lateStudent->id, 'in_at' => $meeting->starts_at]);
        $this->record($meeting, $student)->update(['in_at' => $meeting->starts_at, 'in_latitude' => 1]);
        $this->record($meeting, $teacher)->update(['in_at' => $meeting->starts_at]);
        $path = route('attendance.punch', [$meeting, 'out']);

        $this->travelTo($meeting->ends_at);
        $this->actingAs($student)->postJson($path, self::GPS)->assertUnprocessable()->assertJsonValidationErrors('attendance');

        $this->travelTo($meeting->ends_at->addSecond());
        $this->postJson($path, self::GPS)->assertOk();
        $this->assertEquals(self::GPS['latitude'], $this->record($meeting, $student)->out_latitude);

        $this->travelTo($meeting->ends_at->addMinutes(30));
        $this->actingAs($teacher)->postJson($path, self::GPS)->assertOk();
        $this->assertFalse($this->record($meeting, $lateStudent)->missingExit(CarbonImmutable::now()));

        $this->travelTo($meeting->ends_at->addMinutes(30)->addSecond());
        $this->actingAs($lateStudent)->postJson($path, self::GPS)->assertUnprocessable()->assertJsonValidationErrors('attendance');
        $this->assertTrue($this->record($meeting, $lateStudent)->missingExit(CarbonImmutable::now()));
    }

    public function test_an_unenrolled_user_cannot_clock_in_and_exit_requires_entry(): void
    {
        [, $meeting, $student] = $this->sample();
        $this->travelTo($meeting->starts_at);
        $outsider = User::factory()->create();
        $this->actingAs($outsider)->postJson(route('attendance.punch', [$meeting, 'in']), self::GPS)->assertNotFound();
        $this->travelTo($meeting->ends_at->addSecond());
        $this->actingAs($student)->postJson(route('attendance.punch', [$meeting, 'out']), self::GPS)
            ->assertUnprocessable()->assertJsonValidationErrors('attendance');
    }

    public function test_attendance_advances_through_configured_break_stages_using_server_time(): void
    {
        [, $meeting, $student, $teacher, $admin] = $this->sample();
        $this->travelTo($meeting->starts_at->subHour());
        $edit = route('admin.meetings.update', $meeting);
        $hours = ['date' => '2026-11-23', 'start_time' => '08:00', 'end_time' => '09:00'];

        $this->actingAs($admin)->patch($edit, [...$hours, 'break_start_time' => '08:20'])
            ->assertSessionHasErrors('break_end_time');
        $this->patch($edit, [...$hours, 'break_start_time' => '08:30', 'break_end_time' => '08:20'])
            ->assertSessionHasErrors('break_end_time');
        $this->patch($edit, [...$hours, 'break_start_time' => '08:20', 'break_end_time' => '08:30'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($meeting->fresh()->break_starts_at->eq(Wib::parse('2026-11-23 08:20')));

        $url = fn (string $action) => route('attendance.punch', [$meeting, $action]);
        $this->actingAs($student)->get(route('home'))->assertOk()->assertSee('Dibuka 07.45 WIB');
        $this->travelTo(Wib::parse('2026-11-23 08:00'));
        $this->postJson($url('break'), self::GPS)->assertUnprocessable();
        $this->postJson($url('in'), self::GPS)->assertOk();
        $this->get(route('home'))->assertOk()->assertSee('Dibuka 08.20 WIB');

        $this->travelTo(Wib::parse('2026-11-23 08:19:59'));
        $this->postJson($url('break'), self::GPS)->assertUnprocessable();
        $this->travelTo(Wib::parse('2026-11-23 08:20'));
        $this->postJson($url('resume'), self::GPS)->assertUnprocessable();
        $this->postJson($url('break'), self::GPS)->assertOk();
        $this->postJson($url('break'), array_replace(self::GPS, ['latitude' => 0]))->assertOk();
        $this->assertEquals(self::GPS['latitude'], $this->record($meeting, $student)->break_latitude);
        $this->get(route('home'))->assertOk()->assertSee('Dibuka 08.30 WIB')->assertDontSee('data-action="break"', false);

        $this->travelTo(Wib::parse('2026-11-23 08:30'));
        $this->postJson($url('resume'), self::GPS)->assertOk();
        $this->assertNotNull($this->record($meeting, $student)->resume_at);
        $this->postJson($url('out'), self::GPS)->assertUnprocessable();
        $this->travelTo($meeting->ends_at->addSecond());
        $this->get(route('home'))->assertOk()->assertSee('data-action="out" data-label="Pulang" data-state="open"', false)
            ->assertSee('<article class="card meeting-card">', false);
        $this->postJson($url('out'), self::GPS)->assertOk();
        $this->get(route('home'))->assertOk()->assertSee('09.00.01 WIB')->assertDontSee('data-action="out"', false)
            ->assertSee('<article class="card meeting-card">', false);

        $this->record($meeting, $teacher)->update(['in_at' => $meeting->starts_at]);
        $this->actingAs($teacher)->postJson($url('break'), self::GPS)->assertUnprocessable();
        $this->postJson($url('out'), self::GPS)->assertOk();
        $this->actingAs($admin)->get(route('admin.reports.show', $this->record($meeting, $student)))->assertOk()
            ->assertSee('08.20.00 WIB')->assertSee('08.30.00 WIB');
    }

    public function test_admin_can_generate_reschedule_and_cancel_individual_meetings(): void
    {
        [$course, $original, $student, $teacher, $admin] = $this->sample();
        $this->travelTo($original->starts_at);
        $this->record($original, $student)->update(['in_at' => $original->starts_at]);

        $this->actingAs($admin)->post(route('admin.courses.recurring', $course), [
            'weekdays' => ['3', '1'], 'weekly_start_time' => '09:00', 'weekly_end_time' => '10:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame([1, 3], $course->fresh()->weekly_schedule['weekdays']);
        $this->assertSame(10, $course->meetings()->count());
        $this->assertTrue($course->meetings()->where('starts_at', Wib::parse('2026-11-25 09:00'))->exists());
        $this->assertFalse($course->meetings()->where('starts_at', Wib::parse('2026-11-24 09:00'))->exists());
        $meeting = $course->meetings()->where('starts_at', Wib::parse('2026-11-30 09:00'))->firstOrFail();
        $this->assertSame(2, $meeting->attendances()->count());

        $this->patch(route('admin.meetings.update', $meeting), [
            'date' => '2026-12-01', 'start_time' => '10:00', 'end_time' => '11:00',
        ])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-01 10:00', Wib::date($meeting->fresh()->starts_at, 'Y-m-d H:i'));

        $this->patch(route('admin.meetings.update', $original), [
            'date' => '2026-12-01', 'start_time' => '11:00', 'end_time' => '12:00',
        ])->assertSessionHasErrors('meeting');

        $pending = $this->record($meeting, $student)->requests()->create([
            'kind' => 'permission', 'reason' => 'Keperluan keluarga.',
        ]);
        $this->post(route('admin.meetings.cancel', $meeting))->assertSessionHasNoErrors();
        $this->assertNotNull($meeting->fresh()->cancelled_at);
        $this->assertSame('rejected', $pending->fresh()->status);
        $this->assertSame('Pertemuan dibatalkan.', $pending->fresh()->decision_note);
        $this->get(route('admin.reports.index', ['from' => '2026-12-01', 'until' => '2026-12-01']))
            ->assertOk()->assertSee('Belum ada catatan');

        $this->patch(route('admin.courses.update', $course), [
            'name' => $course->name, 'code' => $course->code, 'members' => [$teacher->id],
        ])->assertSessionHasNoErrors();
        $future = $course->meetings()->where('starts_at', Wib::parse('2026-12-07 09:00'))->firstOrFail();
        $this->assertEquals([$teacher->id], $future->attendances()->pluck('user_id')->all());
        $this->assertNotNull($this->record($original, $student)->entry());
    }

    public function test_weekly_schedule_extends_and_preserves_individual_exceptions_and_activity_on_edit(): void
    {
        [$course, $original, $student, , $admin] = $this->sample();
        $this->travelTo($original->starts_at);
        $this->actingAs($admin)->get(route('admin.courses.show', $course))->assertOk()
            ->assertSee('name="weekdays[]"', false)->assertDontSee('name="first_date"', false);
        $route = route('admin.courses.recurring', $course);
        $this->post($route, ['weekly_start_time' => '13:00', 'weekly_end_time' => '14:00'])
            ->assertSessionHasErrors('weekdays');
        $plan = [
            'weekdays' => ['1', '5'], 'weekly_start_time' => '13:00', 'weekly_end_time' => '14:00',
            'weekly_break_start_time' => '13:20', 'weekly_break_end_time' => '13:30',
        ];
        $this->post($route, $plan)->assertSessionHasNoErrors();
        $this->post($route, $plan)->assertSessionHasNoErrors();
        $this->assertSame(9, $course->meetings()->whereNotNull('recurring_date')->count());
        $this->assertTrue($course->meetings()->where('break_ends_at', Wib::parse('2026-12-11 13:30'))->exists());

        $moved = $course->meetings()->where('recurring_date', '2026-11-27')->firstOrFail();
        $this->patch(route('admin.meetings.update', $moved), [
            'date' => '2026-11-28', 'start_time' => '13:00', 'end_time' => '14:00',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($moved->fresh()->recurring_override);

        $cancelled = $course->meetings()->where('recurring_date', '2026-12-04')->firstOrFail();
        $this->post(route('admin.meetings.cancel', $cancelled))->assertSessionHasNoErrors();
        $withRequest = $course->meetings()->where('recurring_date', '2026-12-07')->firstOrFail();
        $this->record($withRequest, $student)->requests()->create(['kind' => 'permission', 'reason' => 'Keperluan keluarga.']);

        $this->post($route, [
            ...$plan, 'weekdays' => ['5'], 'weekly_start_time' => '14:00', 'weekly_end_time' => '15:00',
            'weekly_break_start_time' => '14:20', 'weekly_break_end_time' => '14:30',
        ])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($course->meetings()->find($moved->id));
        $this->assertNotNull($cancelled->fresh()->cancelled_at);
        $this->assertNotNull($course->meetings()->find($withRequest->id));
        $this->assertFalse($course->meetings()->where('recurring_date', '2026-11-30')->exists());
        $this->assertTrue($course->meetings()->where('starts_at', Wib::parse('2026-12-11 14:00'))->exists());

        $this->travelTo(Wib::parse('2026-12-02 06:00'));
        $this->artisan('jadwal:perpanjang')->assertSuccessful();
        $this->assertTrue($course->meetings()->where('starts_at', Wib::parse('2026-12-25 14:00'))->exists());
        $this->delete(route('admin.courses.recurring.destroy', $course))->assertSessionHasNoErrors();
        $this->assertNull($course->fresh()->weekly_schedule);
        $this->assertFalse($course->meetings()->where('recurring_date', '2026-12-25')->exists());
        $this->assertNotNull($course->meetings()->find($withRequest->id));
    }

    public function test_student_can_read_official_holiday_calendars_and_current_wib_year(): void
    {
        [, , $student, $teacher] = $this->sample();
        $this->travelTo(Wib::parse('2027-01-01 00:10'));
        $this->actingAs($student)->get(route('holidays.index'))->assertOk()
            ->assertSee('Tanggal merah 2027')->assertSee('Libur nasional')->assertSee('Cuti bersama')
            ->assertSee('Jumat, 01 Januari 2027');
        $this->get(route('holidays.index', ['tahun' => 2026]))->assertOk()
            ->assertSee('Tanggal merah 2026')->assertSee('Kamis, 24 Desember 2026');
        $this->get(route('holidays.index', ['tahun' => 2030]))->assertNotFound();
        $this->actingAs($teacher)->get(route('holidays.index'))->assertForbidden();
    }

    public function test_admin_approves_correction_and_permission_and_sees_location(): void
    {
        [, $meeting, $student, $teacher, $admin] = $this->sample();
        $this->travelTo($meeting->ends_at->addMinutes(40));
        $record = $this->record($meeting, $student);
        $record->update(['in_at' => $meeting->starts_at, 'in_latitude' => self::GPS['latitude'], 'in_longitude' => self::GPS['longitude'], 'in_accuracy' => 15]);

        $this->actingAs($student)->post(route('requests.store'), [
            'attendance_id' => $record->id, 'kind' => 'correction', 'reason' => 'Lupa absen pulang.',
            'proposed_out_at' => Wib::date($meeting->ends_at->addMinute(), 'Y-m-d\TH:i:s'),
        ])->assertSessionHasNoErrors();
        $correction = AttendanceRequest::where('attendance_id', $record->id)->firstOrFail();

        $this->actingAs($teacher)->post(route('requests.store'), [
            'attendance_id' => $this->record($meeting, $teacher)->id, 'kind' => 'permission', 'reason' => 'Keperluan keluarga.',
        ])->assertSessionHasNoErrors();
        $permission = AttendanceRequest::where('kind', 'permission')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.requests.index'))->assertOk()->assertSee('Lupa absen pulang.');
        foreach ([$correction, $permission] as $submission) {
            $this->post(route('admin.requests.review', $submission), [
                'decision' => 'approved', 'decision_note' => 'Sudah diperiksa.',
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame('permission', $this->record($meeting, $teacher)->status(CarbonImmutable::now()));
        $this->assertTrue($record->fresh()->exitTime()->equalTo($meeting->ends_at->addMinute()));
        $this->assertEquals($admin->id, $correction->fresh()->reviewed_by);
        $this->get(route('admin.reports.show', $record))->assertOk()->assertSee('106.8271528')->assertSee('Sudah diperiksa.');
        $this->actingAs($teacher)->get(route('teaching.roster', $meeting))->assertOk()->assertDontSee('106.8271528');
        $this->actingAs($student)->get(route('requests.index'))->assertOk()->assertSee('Disetujui')->assertSee('Sudah diperiksa.');
    }

    public function test_admin_can_create_accounts_and_add_a_makeup_meeting(): void
    {
        [$course, , , , $admin] = $this->sample();
        $this->actingAs($admin)->get(route('admin.accounts.create'))->assertOk()->assertSee('Tambah akun');
        $this->post(route('admin.accounts.store'), [
            'name' => 'Anggota Baru', 'email' => 'anggota@example.test', 'role' => 'student',
            'password' => 'ujiKataSandi123',
        ])->assertSessionHasNoErrors();

        $account = User::where('email', 'anggota@example.test')->firstOrFail();
        $this->get(route('admin.accounts.edit', $account))->assertOk();
        $this->patch(route('admin.accounts.update', $account), [
            'name' => 'Anggota Diperbarui', 'email' => $account->email, 'active' => '0',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($account->fresh()->active);

        $this->post(route('admin.courses.meetings.store', $course), [
            'date' => '2026-12-01', 'start_time' => '14:00', 'end_time' => '15:00',
        ])->assertSessionHasNoErrors();
        $meeting = $course->meetings()->where('starts_at', Wib::parse('2026-12-01 14:00'))->firstOrFail();
        $this->assertSame(2, $meeting->attendances()->count());

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $account->email, 'password' => 'ujiKataSandi123'])
            ->assertSessionHasErrors('email');
    }

    public function test_account_deletion_preserves_history_and_excludes_future_roster_entries(): void
    {
        [$course, $meeting, $student, $teacher, $admin] = $this->sample();
        $this->travelTo($meeting->ends_at->addMinute());
        $record = $this->record($meeting, $student);
        $record->update(['in_at' => $meeting->starts_at]);
        $future = $course->meetings()->create([
            'starts_at' => $meeting->starts_at->addDay(), 'ends_at' => $meeting->ends_at->addDay(),
        ]);
        $future->addParticipants([$student->id, $teacher->id]);

        $this->actingAs($student)->delete(route('admin.accounts.destroy', $teacher))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.accounts.index'))->assertOk()
            ->assertSee('<table class="account-table">', false)->assertSee('Hapus '.$student->name);
        $this->get(route('admin.accounts.show', $student))->assertOk()->assertSee($student->email)->assertSee($course->name);
        $this->delete(route('admin.accounts.destroy', $admin))->assertForbidden();
        $this->delete(route('admin.accounts.destroy', $student))->assertRedirect(route('admin.accounts.index'));

        $this->assertSoftDeleted($student);
        $this->get(route('admin.accounts.index'))->assertOk()->assertDontSee($student->email);
        $this->get(route('admin.accounts.show', $student))->assertNotFound();
        $this->assertDatabaseHas('attendances', ['id' => $record->id, 'user_id' => $student->id]);
        $this->get(route('admin.reports.show', $record))->assertOk()->assertSee($student->name);
        $this->get(route('admin.reports.index', ['from' => '2026-11-24']))
            ->assertOk()->assertSee($teacher->name)->assertDontSee($student->name);
        $this->actingAs($teacher)->get(route('teaching.roster', $meeting))->assertOk()->assertSee($student->name);
        $this->get(route('teaching.roster', $future))->assertOk()->assertDontSee($student->name);
    }

    public function test_csv_matches_role_course_and_date_filters(): void
    {
        [$course, $meeting, $student, $teacher, $admin] = $this->sample();
        $this->travelTo($meeting->ends_at->addHour());
        $this->record($meeting, $student)->update(['in_at' => $meeting->starts_at->addSeconds(72)]);
        $filters = ['course' => $course->id, 'role' => 'student', 'from' => '2026-11-23', 'until' => '2026-11-23'];

        $this->actingAs($admin)->get(route('admin.reports.index', $filters))
            ->assertOk()->assertSee($student->name)->assertDontSee($teacher->name);
        $csv = $this->get(route('admin.reports.export', $filters))->assertOk()->streamedContent();
        $this->assertStringContainsString($student->name, $csv);
        $this->assertStringNotContainsString($teacher->name, $csv);
        $this->assertStringContainsString('1 menit 12 detik', $csv);
        $this->assertStringContainsString('Belum absen pulang', $csv);
    }

    private function sample(): array
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $admin = User::factory()->create(['role' => 'admin']);
        $course = Course::create(['name' => 'Bahasa Inggris Dasar', 'code' => 'ING-A01']);
        $course->members()->attach([$student->id, $teacher->id]);

        $start = Wib::parse('2026-11-23 08:00');
        $meeting = $course->meetings()->create(['starts_at' => $start, 'ends_at' => $start->addHour()]);
        foreach ([$student, $teacher] as $user) {
            $meeting->attendances()->create(['user_id' => $user->id]);
        }

        return [$course, $meeting, $student, $teacher, $admin];
    }

    private function record(Meeting $meeting, User $user): Attendance
    {
        return $meeting->attendances()->where('user_id', $user->id)->firstOrFail();
    }
}
