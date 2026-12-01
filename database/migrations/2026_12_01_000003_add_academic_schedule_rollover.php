<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_terms', function (Blueprint $table) {
            $table->json('cohort_classes')->nullable();
            $table->timestamp('schedule_archived_at')->nullable();
        });

        Schema::table('academic_schedules', function (Blueprint $table) {
            $table->unsignedTinyInteger('sks')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('academic_schedules')->whereNull('sks')->update(['sks' => 0]);

        Schema::table('academic_schedules', function (Blueprint $table) {
            $table->unsignedTinyInteger('sks')->default(0)->change();
        });

        Schema::table('academic_terms', function (Blueprint $table) {
            $table->dropColumn(['cohort_classes', 'schedule_archived_at']);
        });
    }
};
