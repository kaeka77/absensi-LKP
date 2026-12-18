<?php

use App\Models\User;
use App\Support\WeeklySchedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('jadwal:perpanjang', function (WeeklySchedule $weeklySchedule) {
    $weeklySchedule->extendAll();
})->purpose('Siapkan pertemuan dari jadwal mingguan yang aktif');

Schedule::command('jadwal:perpanjang')->hourly();

Artisan::command('ruanghadir:admin {email} {--name=}', function () {
    $name = $this->option('name') ?: $this->ask('Nama admin');
    $password = $this->secret('Kata sandi admin (minimal 8 karakter)');
    $data = Validator::make([
        'name' => $name, 'email' => $this->argument('email'), 'password' => $password,
    ], [
        'name' => 'required|string|max:100', 'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:8|max:72',
    ]);

    if ($data->fails()) {
        foreach ($data->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    User::create($data->validated() + ['role' => 'admin']);
    $this->info('Akun admin dibuat.');

    return 0;
})->purpose('Buat akun admin RuangHadir');
