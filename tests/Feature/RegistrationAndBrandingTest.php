<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\StudentRegistration;
use App\Models\User;
use App\Support\Wib;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationAndBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_limits_the_student_to_the_selected_course(): void
    {
        $this->travelTo(Wib::parse('2026-11-23 08:00'));
        $english = Course::create(['name' => 'Bahasa Inggris', 'code' => 'ING']);
        $design = Course::create(['name' => 'Desain Grafis', 'code' => 'DG']);
        $current = $english->meetings()->create(['starts_at' => now()->subMinutes(5), 'ends_at' => now()->addHour()]);
        $future = $english->meetings()->create(['starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour()]);
        $past = $english->meetings()->create(['starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHour()]);
        $cancelled = $english->meetings()->create([
            'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHour(), 'cancelled_at' => now(),
        ]);
        $other = $design->meetings()->create(['starts_at' => now(), 'ends_at' => now()->addHour()]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('registration.create'))->assertOk()
            ->assertSee('<select name="course_id" id="course_id" required', false)
            ->assertSee('Bahasa Inggris · ING')->assertSee('Desain Grafis · DG');
        $this->from(route('registration.create'))->post(route('registration.store'), [
            'name' => 'Siswa Baru', 'email' => 'new@example.test', 'course_id' => $english->id,
        ])->assertSessionHasErrors('password');
        $this->get(route('registration.create'))->assertOk()
            ->assertSee('value="'.$english->id.'" selected', false);
        $this->post(route('registration.store'), [
            'name' => 'Siswa Baru', 'email' => 'new@example.test', 'password' => 'kataSandi123',
            'course_id' => $english->id, 'role' => 'admin', 'active' => true,
        ])->assertRedirect(route('registration.status'));

        $student = User::where('email', 'new@example.test')->firstOrFail();
        $registration = $student->registration;
        $this->assertFalse($student->active);
        $this->assertSame('student', $student->role);
        $this->assertSame('pending', $registration->status);
        $this->assertFalse($student->courses()->exists());
        $this->get('/')->assertRedirect(route('registration.status'));
        $this->get(route('registration.status'))->assertOk()->assertSee('Pendaftaran sedang ditinjau');
        $this->get(route('profile.edit'))->assertRedirect(route('registration.status'));
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $student->email, 'password' => 'kataSandi123',
        ])->assertRedirect(route('registration.status'));

        $this->actingAs($admin)->get(route('admin.registrations.index'))->assertOk()->assertSee($student->name);
        $this->patch(route('admin.courses.update', $english), [
            'name' => $english->name, 'code' => $english->code, 'members' => [$student->id],
        ])->assertSessionHasErrors('members');
        $this->post(route('admin.registrations.review', $registration), ['decision' => 'approved'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($student->fresh()->active);
        $this->assertSame('approved', $registration->fresh()->status);
        $this->assertSame($admin->id, $registration->fresh()->reviewed_by);
        $this->assertSame([$english->id], $student->courses()->pluck('courses.id')->all());
        $this->assertEqualsCanonicalizing([$current->id, $future->id], $student->attendances()->pluck('meeting_id')->all());

        $this->post(route('admin.registrations.review', $registration), ['decision' => 'approved'])
            ->assertSessionHasErrors('decision');
        $this->patch(route('admin.courses.update', $design), [
            'name' => $design->name, 'code' => $design->code, 'members' => [$student->id],
        ])->assertSessionHasErrors('members');
        $this->assertFalse($past->attendances()->exists());
        $this->assertFalse($cancelled->attendances()->exists());

        $this->actingAs($student->fresh())->get(route('registration.status'))->assertRedirect(route('home'));
        $this->get('/')->assertOk()->assertSee($english->name)->assertDontSee($design->name);
        $this->get(route('profile.edit'))->assertOk()->assertSee($english->name)->assertDontSee($design->name);
        $gps = ['latitude' => -6, 'longitude' => 106, 'accuracy' => 12];
        $this->postJson(route('attendance.punch', [$other, 'in']), $gps)->assertNotFound();
        $this->postJson(route('attendance.punch', [$current, 'in']), $gps)->assertOk();
    }

    public function test_rejected_registration_shows_the_decision_without_granting_access(): void
    {
        $course = Course::create(['name' => 'Bahasa Inggris', 'code' => 'ING']);
        $student = User::factory()->create(['active' => false]);
        $registration = $student->registration()->create(['course_id' => $course->id]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.registrations.review', $registration), ['decision' => 'rejected'])
            ->assertSessionHasErrors('decision_note');
        $this->post(route('admin.registrations.review', $registration), [
            'decision' => 'rejected', 'decision_note' => 'Kelas tersebut sudah penuh.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $registration->fresh()->status);
        $this->assertFalse($student->fresh()->active);
        $this->assertFalse($student->courses()->exists());

        $this->actingAs($student)->get(route('registration.status'))->assertOk()->assertSee('Kelas tersebut sudah penuh.');
        $this->get(route('history'))->assertRedirect(route('registration.status'));
    }

    public function test_deleted_pending_registration_cannot_be_approved(): void
    {
        $course = Course::create(['name' => 'Bahasa Inggris', 'code' => 'ING']);
        $student = User::factory()->create(['active' => false]);
        $admin = User::factory()->create(['role' => 'admin']);
        $registration = $student->registration()->create(['course_id' => $course->id]);

        $this->actingAs($admin)->delete(route('admin.accounts.destroy', $student))->assertRedirect(route('admin.accounts.index'));
        $this->get(route('admin.registrations.index'))->assertOk()->assertDontSee($student->name);
        $this->post(route('admin.registrations.review', $registration), ['decision' => 'approved'])->assertNotFound();
        $this->assertFalse($course->members()->exists());
    }

    public function test_student_can_edit_identity_and_change_a_password_with_current_credentials(): void
    {
        $student = User::factory()->create();
        $other = User::factory()->create();
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($student)->get(route('profile.edit'))->assertOk()->assertSee('Simpan profil');
        $this->patch(route('profile.update'), ['name' => 'Nama Baru', 'email' => $other->email])
            ->assertSessionHasErrors('email', errorBag: 'profile');
        $this->patch(route('profile.update'), [
            'name' => 'Nama Baru', 'email' => 'updated@example.test', 'role' => 'admin',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $student->fresh()->name);
        $this->assertSame('updated@example.test', $student->fresh()->email);
        $this->assertSame('student', $student->fresh()->role);
        $this->patch(route('profile.password'), ['current_password' => 'salah', 'password' => 'PasswordBaru123'])
            ->assertSessionHasErrors('current_password', errorBag: 'credentials');
        $this->patch(route('profile.password'), ['current_password' => 'password', 'password' => 'PasswordBaru123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('PasswordBaru123', $student->fresh()->password));

        $this->actingAs($teacher)->get(route('profile.edit'))->assertForbidden();
    }

    public function test_admin_can_set_a_display_name_and_use_it_without_the_logo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $route = route('admin.branding.identity');
        $identity = ['display_name' => 'LKP Cakrawala', 'show_logo' => '0'];

        $this->actingAs($student)->patch($route, $identity)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.branding.edit'))->assertRedirect(route('admin.settings.index'));
        $this->get(route('admin.settings.index'))->assertOk()->assertSee('Pengaturan')->assertSee('Nama saja');
        $this->patch($route, ['display_name' => ' ', 'show_logo' => '0'])
            ->assertSessionHasErrors('display_name');
        $this->patch($route, $identity)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('site_branding', ['id' => 1, 'display_name' => 'LKP Cakrawala', 'show_logo' => 0]);
        $this->get(route('home'))->assertOk()
            ->assertSee('<title>Beranda Admin · LKP Cakrawala</title>', false)
            ->assertSee('LKP Cakrawala — Beranda')
            ->assertDontSee('class="brand-logo"', false);

        $this->post(route('logout'));
        $this->get(route('login'))->assertOk()
            ->assertSee('<title>Masuk ke akun · LKP Cakrawala</title>', false)
            ->assertDontSee('class="brand-logo"', false);
        $this->get(route('branding.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->actingAs($admin)->patch($route, array_replace($identity, ['show_logo' => '1']))
            ->assertSessionHasNoErrors();
        $this->get(route('home'))->assertOk()->assertSee('class="brand-logo"', false);
    }

    public function test_only_admin_can_upload_and_reset_a_public_logo(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAHgAAAAwCAYAAADab77TAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAALUlEQVR4nO3BMQEAAADCoPVPbQwfoAAAAAAAAAAAAAAAAAAAAAAAAAAAAAB4GlowAAEpb/M4AAAAAElFTkSuQmCC');
        $logo = UploadedFile::fake()->createWithContent('logo.png', $image);

        $this->get(route('branding.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($student)->post(route('admin.branding.update'), ['logo' => $logo])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk()
            ->assertSee('Logo bawaan')->assertSee('width="525"', false)->assertSee('height="526"', false);
        $this->post(route('admin.branding.update'), ['logo' => UploadedFile::fake()->create('logo.txt')])
            ->assertSessionHasErrors('logo');
        $this->post(route('admin.branding.update'), ['logo' => $logo])->assertSessionHasNoErrors();
        $path = DB::table('site_branding')->value('logo_path');
        Storage::disk('local')->assertExists($path);
        $this->assertSame($image, Storage::disk('local')->get($path));
        $this->get(route('admin.settings.index'))->assertOk()->assertSee('Logo kustom')
            ->assertSee('width="120"', false)->assertSee('height="48"', false)
            ->assertSee('Hapus logo kustom');
        $response = $this->get(route('branding.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->withHeader('If-None-Match', $response->headers->get('ETag'))->get(route('branding.logo'))->assertStatus(304);

        $this->delete(route('admin.branding.reset'))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($path);
        $this->assertNull(DB::table('site_branding')->value('logo_path'));
        $this->flushHeaders()->get(route('branding.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');
    }
}
