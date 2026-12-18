<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\RequireRole;
use App\Support\PunchAction;
use Illuminate\Support\Facades\Route;

Route::get('/logo', [BrandingController::class, 'show'])->withoutMiddleware('web')->name('branding.logo');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [RegistrationController::class, 'create'])->name('registration.create');
    Route::post('/daftar', [RegistrationController::class, 'store'])->middleware('throttle:5,1')->name('registration.store');
    Route::get('/masuk', [SessionController::class, 'create'])->name('login');
    Route::post('/masuk', [SessionController::class, 'store'])->middleware('throttle:12,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::view('/keluar', 'logout')->name('logout.confirm');
    Route::post('/keluar', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/status-pendaftaran', [RegistrationController::class, 'status'])->name('registration.status');

    Route::middleware(RequireRole::class.':student')->group(function () {
        Route::get('/hari-libur', HolidayController::class)->name('holidays.index');
        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profil/kata-sandi', [ProfileController::class, 'password'])->name('profile.password');
    });

    Route::middleware(RequireRole::class.':student,teacher,admin')->group(function () {
        Route::get('/', [AttendanceController::class, 'home'])->name('home');
        Route::get('/jam-server', [AttendanceController::class, 'clock'])->name('clock');
    });

    Route::middleware(RequireRole::class.':student,teacher')->group(function () {
        Route::get('/riwayat', [AttendanceController::class, 'history'])->name('history');
        Route::post('/pertemuan/{meeting}/absen/{action}', [AttendanceController::class, 'punch'])
            ->whereIn('action', array_column(PunchAction::cases(), 'value'))->name('attendance.punch');
        Route::get('/pengajuan', [RequestController::class, 'index'])->name('requests.index');
        Route::post('/pengajuan', [RequestController::class, 'store'])->name('requests.store');
    });

    Route::middleware(RequireRole::class.':teacher')->group(function () {
        Route::get('/kelas-saya', [AttendanceController::class, 'teaching'])->name('teaching');
        Route::get('/kelas-saya/{meeting}', [AttendanceController::class, 'roster'])->name('teaching.roster');
    });

    Route::prefix('admin')->name('admin.')->middleware(RequireRole::class.':admin')->group(function () {
        Route::get('/pendaftaran', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::post('/pendaftaran/{registration}', [RegistrationController::class, 'review'])->name('registrations.review');
        Route::get('/logo', fn () => to_route('admin.settings.index'))->name('branding.edit');
        Route::get('/pengaturan', [BrandingController::class, 'edit'])->name('settings.index');
        Route::patch('/logo/identitas', [BrandingController::class, 'updateIdentity'])->name('branding.identity');
        Route::post('/logo', [BrandingController::class, 'update'])->name('branding.update');
        Route::delete('/logo', [BrandingController::class, 'reset'])->name('branding.reset');
        Route::resource('akun', AccountController::class)
            ->parameters(['akun' => 'user'])->names('accounts');
        Route::resource('kelas', CourseController::class)
            ->parameters(['kelas' => 'course'])->only(['index', 'store', 'show', 'update'])->names('courses');
        Route::post('/kelas/{course}/rutin', [CourseController::class, 'recurring'])->name('courses.recurring');
        Route::delete('/kelas/{course}/rutin', [CourseController::class, 'stopRecurring'])->name('courses.recurring.destroy');
        Route::post('/kelas/{course}/pertemuan', [CourseController::class, 'addMeeting'])->name('courses.meetings.store');
        Route::get('/pertemuan/{meeting}', [CourseController::class, 'editMeeting'])->name('meetings.edit');
        Route::patch('/pertemuan/{meeting}', [CourseController::class, 'updateMeeting'])->name('meetings.update');
        Route::post('/pertemuan/{meeting}/batal', [CourseController::class, 'cancelMeeting'])->name('meetings.cancel');
        Route::get('/pengajuan', [RequestController::class, 'reviewQueue'])->name('requests.index');
        Route::post('/pengajuan/{submission}', [RequestController::class, 'review'])->name('requests.review');
        Route::get('/rekap', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/rekap/csv', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/rekap/{attendance}', [ReportController::class, 'show'])->name('reports.show');
    });
});
