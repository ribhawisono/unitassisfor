<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('exam_schedules', fn (Blueprint $table) => $table->renameColumn('semester', 'exam_period'));
        Schema::table('exam_schedules', fn (Blueprint $table) => $table->unsignedTinyInteger('semester')->nullable());
    }

    public function down(): void
    {
        Schema::table('exam_schedules', fn (Blueprint $table) => $table->dropColumn('semester'));
        Schema::table('exam_schedules', fn (Blueprint $table) => $table->renameColumn('exam_period', 'semester'));
    }
};
