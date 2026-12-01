<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('information', function (Blueprint $table) {
            $table->string('status')->default('published');
            $table->dateTime('published_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('information', fn (Blueprint $table) => $table->dropColumn(['status', 'published_at']));
    }
};
