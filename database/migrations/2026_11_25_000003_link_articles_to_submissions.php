<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historical articles lack a reliable submission identifier, so retain them as-is.
        Schema::table('articles', function (Blueprint $table) {
            $table->foreignId('article_submission_id')->nullable()->unique()
                ->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['article_submission_id']);
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->dropUnique(['article_submission_id']);
            $table->dropColumn('article_submission_id');
        });
    }
};
