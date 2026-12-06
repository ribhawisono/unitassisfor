<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_ujian')->index();
            $table->string('tahun_akademik');
            $table->string('semester');
            $table->string('prodi')->default('Sistem Informasi');
            $table->string('kategori_kelas');
            $table->string('lokasi_gedung')->nullable();
            $table->string('hari')->nullable();
            $table->date('tanggal')->nullable();
            $table->string('jam_mulai')->nullable();
            $table->string('jam_selesai')->nullable();
            $table->string('kdmk');
            $table->string('mata_kuliah');
            $table->unsignedInteger('jumlah_peserta')->nullable();
            $table->string('metode')->default('Luring');
            $table->text('ruang')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_schedules');
    }
};
