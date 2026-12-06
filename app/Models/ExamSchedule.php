<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    public const TYPES = ['UTS', 'UAS', 'UPM'];
    public const CLASSES = ['Reguler', 'Sore (Karyawan A)'];

    protected $fillable = [
        'jenis_ujian', 'tahun_akademik', 'exam_period', 'semester', 'prodi',
        'kategori_kelas', 'lokasi_gedung', 'hari', 'tanggal',
        'jam_mulai', 'jam_selesai', 'kdmk', 'mata_kuliah',
        'jumlah_peserta', 'metode', 'ruang',
    ];
    protected $casts = ['semester' => 'integer', 'tanggal' => 'date', 'jumlah_peserta' => 'integer'];
}
