<?php

use Database\Seeders\LegacyContentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category');
            $table->date('date');
            $table->string('date_label');
            $table->text('cover_image')->nullable();
            $table->text('excerpt');
            $table->text('description');
            $table->text('drive_folder_id')->nullable();
            $table->json('gallery')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('academic_modules', function (Blueprint $table) {
            $table->unsignedSmallInteger('semester')->primary();
            $table->text('module_path')->nullable();
            $table->timestamps();
        });

        (new LegacyContentSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_modules');
        Schema::dropIfExists('events');
    }
};
