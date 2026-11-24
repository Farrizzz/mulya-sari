<?php

use App\Models\User;
use App\Services\Access;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('akun:buat {email} {nama} {peran=operator} {--koreksi}', function (string $email, string $nama, string $peran): int {
    $email = Str::lower(trim($email));
    $nama = trim($nama);
    $validator = Validator::make(compact('email', 'nama', 'peran'), [
        'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        'nama' => ['required', 'string', 'max:255'],
        'peran' => ['required', Rule::in([...Access::STAFF_ROLES, 'owner'])],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }
    if ($this->option('koreksi') && $peran === 'owner') {
        $this->error('Izin koreksi hanya tersedia untuk akun petugas.');

        return 1;
    }

    $password = Str::random(24);
    $user = new User(['name' => $nama, 'email' => $email, 'password' => $password]);
    $user->role = $peran === 'owner' ? 'owner' : 'operator';
    $user->can_adjust = $this->option('koreksi');
    $user->save();

    $this->line("Email: {$email}");
    $this->line("Kata sandi: {$password}");

    return 0;
})->purpose('Buat akun petugas dan tampilkan kata sandinya sekali');
