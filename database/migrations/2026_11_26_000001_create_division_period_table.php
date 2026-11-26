<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('division_period', function (Blueprint $table) {
            $table->foreignId('division_id')->constrained()->cascadeOnDelete();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->primary(['period_id', 'division_id']);
        });

        // Retain every existing assignment, including divisions shared between periods.
        $columns = ['division_id', 'period_id'];
        DB::table('division_period')->insertUsing($columns, DB::table('members')->select($columns)->distinct());
    }

    public function down(): void
    {
        Schema::dropIfExists('division_period');
    }
};
