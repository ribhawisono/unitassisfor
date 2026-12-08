<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_terms', fn (Blueprint $table) => $table->text('catatan_kaki')->nullable());
    }

    public function down(): void
    {
        Schema::table('academic_terms', fn (Blueprint $table) => $table->dropColumn('catatan_kaki'));
    }
};
