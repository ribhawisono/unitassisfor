<?php

use App\Models\Article;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->unsignedInteger('reading_minutes')->default(1);
        });

        // Calculate this once for legacy rows so list requests can omit article bodies.
        DB::table('articles')->select('id', 'content')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                DB::table('articles')->where('id', $row->id)->update([
                    'reading_minutes' => Article::readingMinutes($row->content),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $table) => $table->dropColumn('reading_minutes'));
    }
};
