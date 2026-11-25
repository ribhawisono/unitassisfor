<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });

        // Preserve the existing seeded administrator only if its password was rotated.
        $legacyAdmin = DB::table('users')->where('email', 'admin@unitas-si.org')->first();
        if ($legacyAdmin) {
            $usesDefaultPassword = password_verify('admin12345', $legacyAdmin->password);
            DB::table('users')->where('id', $legacyAdmin->id)->update($usesDefaultPassword
                ? ['password' => Hash::make(Str::random(64)), 'remember_token' => null]
                : ['is_admin' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
