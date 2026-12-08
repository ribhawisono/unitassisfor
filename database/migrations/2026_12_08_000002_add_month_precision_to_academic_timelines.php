<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_timelines', fn (Blueprint $table) => $table->boolean('month_only')->default(false));
    }

    public function down(): void
    {
        Schema::table('academic_timelines', fn (Blueprint $table) => $table->dropColumn('month_only'));
    }
};
