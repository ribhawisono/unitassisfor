<?php

use Database\Seeders\DivisionMandates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['full_name', 'tupoksi'] as $column) {
            if (! Schema::hasColumn('divisions', $column)) {
                Schema::table('divisions', function (Blueprint $table) use ($column) {
                    if ($column === 'full_name') {
                        $table->string($column)->nullable();
                    } else {
                        $table->text($column)->nullable();
                    }
                });
            }
        }
        DivisionMandates::backfill();
    }

    public function down(): void
    {
        Schema::table('divisions', fn (Blueprint $table) => $table->dropColumn(['full_name', 'tupoksi']));
    }
};
