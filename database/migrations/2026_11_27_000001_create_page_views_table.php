<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255);
            $table->string('route_name', 120)->nullable();
            $table->char('visitor_hash', 64);
            $table->string('location', 120);
            $table->date('viewed_date');
            $table->timestamp('created_at');
            foreach (['path', 'visitor_hash', 'location'] as $column) {
                $table->index(['viewed_date', $column]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
