<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('unitas:grant-admin {email}', function () {
    $email = $this->argument('email');
    $password = $this->secret('Kata sandi admin baru (minimal 12 karakter)');
    $confirmation = $this->secret('Konfirmasi kata sandi');
    $validator = Validator::make(
        ['email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
        ['email' => 'required|email|max:255', 'password' => 'required|string|min:12|max:72|confirmed'],
    );

    if ($validator->fails() || strlen($password ?? '') > 72) {
        $this->error('Gunakan email valid, kata sandi 12–72 byte, dan konfirmasi yang sama.');

        return 1;
    }

    $user = User::firstOrNew(['email' => $email]);
    $user->forceFill([
        'name' => $user->name ?? 'Administrator Unitas SI',
        'password' => Hash::make($password),
        'remember_token' => null,
        'is_admin' => true,
    ])->saveOrFail();

    $this->info('Akses admin berhasil diberikan.');

    return 0;
})->purpose('Create or grant administrator access and set a new password');
