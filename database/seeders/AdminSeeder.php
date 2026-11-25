<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Provision administrators explicitly through the console, without seeded credentials.
        if (! User::where('is_admin', true)->exists()) {
            $this->command?->warn('Buat akun admin dengan php artisan unitas:grant-admin <email>.');
        }
    }
}
