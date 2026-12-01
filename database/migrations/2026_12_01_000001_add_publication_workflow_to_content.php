<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['articles', 'events'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('status', 20)->default('published')->index();
                $table->timestamp('published_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['articles', 'events'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropIndex(['status']);
                $table->dropIndex(['published_at']);
                $table->dropColumn(['status', 'published_at']);
            });
        }
    }
};
