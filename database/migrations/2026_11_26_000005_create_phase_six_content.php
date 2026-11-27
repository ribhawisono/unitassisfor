<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_imports', function (Blueprint $t) {
            $t->string('scope')->primary();
            $t->timestamp('imported_at');
        });
        Schema::create('academic_courses', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('semester');
            $t->string('code');
            $t->string('name');
            foreach (['teori_sks', 'praktikum_sks', 'praktek_sks', 'total_sks'] as $c) {
                $t->unsignedTinyInteger($c)->default(0);
            }$t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_published')->default(true);
            $t->timestamps();
            $t->unique(['semester', 'code']);
        });
        Schema::create('campuses', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name');
            $t->string('code');
            $t->text('address');
            $t->text('image')->nullable();
            $t->text('maps_iframe')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });
        Schema::create('campus_facilities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campus_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('attribute_guides', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('periode')->nullable();
            $t->text('lokasi')->nullable();
            $t->string('jam_operasional')->nullable();
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });
        Schema::create('attribute_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('guide_id')->constrained('attribute_guides')->cascadeOnDelete();
            $t->string('title');
            $t->text('description');
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('attribute_faqs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('guide_id')->constrained('attribute_guides')->cascadeOnDelete();
            $t->string('question');
            $t->text('answer');
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::table('articles', function (Blueprint $t) {
            $t->string('category')->default('Mahasiswa');
            $t->date('published_on')->nullable();
            $t->string('date_label')->nullable();
            $t->string('read_time')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $t) => $t->dropColumn(['category', 'published_on', 'date_label', 'read_time']));
        foreach (['attribute_faqs', 'attribute_steps', 'attribute_guides', 'campus_facilities', 'campuses', 'academic_courses', 'content_imports'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
