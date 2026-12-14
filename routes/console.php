<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('akun:buat {email} {nama} {peran=owner} {--koreksi}', function (string $email, string $nama, string $peran): int {
    $email = Str::lower(trim($email));
    $nama = trim($nama);
    $validator = Validator::make(compact('email', 'nama', 'peran'), [
        'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        'nama' => ['required', 'string', 'max:255'],
        'peran' => ['required', Rule::in(['owner'])],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    if (User::query()->exists()) {
        $this->error('Sistem hanya mengizinkan satu akun pemilik. Akun sudah terdaftar.');

        return 1;
    }

    $password = Str::random(24);
    $user = new User(['name' => $nama, 'email' => $email, 'password' => $password]);
    $user->role = 'owner';
    $user->is_active = true;
    $user->can_adjust = true;
    $user->save();

    $this->line("Email: {$email}");
    $this->line("Kata sandi: {$password}");

    return 0;
})->purpose('Buat satu-satunya akun pemilik Mulia Sari dan tampilkan kata sandinya sekali');
