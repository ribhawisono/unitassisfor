<?php

namespace App\Services;

use App\Models\ExamSchedule;
use Illuminate\Http\Request;

class ExamScheduleCatalog
{
    public static function canonicalClass(mixed $value): ?string
    {
        if (is_string($value)) {
            $key = mb_strtolower(trim($value));
            foreach (ExamSchedule::CLASSES as $class) {
                if (mb_strtolower($class) === $key) {
                    return $class;
                }
            }
        }

        return null;
    }

    public static function forPage(Request $request): array
    {
        $catalog = [];
        $resolver = new ExamSemester();
        $latestType = ExamSchedule::where('prodi', 'Sistem Informasi')->orderByDesc('tahun_akademik')
            ->orderByRaw("CASE WHEN LOWER(exam_period) = 'genap' THEN 1 ELSE 0 END DESC")
            ->orderByDesc('tanggal')->latest('id')->value('jenis_ujian');
        foreach (ExamSchedule::TYPES as $type) {
            $query = ExamSchedule::where('jenis_ujian', $type)->where('prodi', 'Sistem Informasi');
            $period = (clone $query)->orderByDesc('tahun_akademik')
                ->orderByRaw("CASE WHEN LOWER(exam_period) IN ('genap', 'even') THEN 1 ELSE 0 END DESC")
                ->latest('id')->first(['tahun_akademik', 'exam_period']);
            if (!$period) {
                continue;
            }
            $rows = $query->where($period->getAttributes())->orderBy('tanggal')->orderBy('jam_mulai')
                ->orderBy('mata_kuliah')->get()->map(function ($exam) use ($resolver) {
                    $separate = $exam->tanggal === null || $exam->metode === 'Jadwal Tersendiri';
                    $day = $separate ? 'Jadwal Tersendiri' : ($exam->tanggal?->locale('id')->translatedFormat('l, j F Y') ?? $exam->hari ?? 'Tanggal belum tersedia');
                    return [
                        'id' => $exam->id, 'kelas' => self::canonicalClass($exam->kategori_kelas) ?? trim($exam->kategori_kelas), 'day' => $day,
                        'slot' => ($times = array_filter([$exam->jam_mulai, $exam->jam_selesai])) ? implode(' - ', array_map(fn ($time) => substr($time, 0, 5), $times)).' WIB' : 'Waktu belum tersedia',
                        'building' => $exam->lokasi_gedung, 'code' => $exam->kdmk, 'course' => $exam->mata_kuliah,
                        'semester' => $exam->semester ?? $resolver->resolve($exam->mata_kuliah, $exam->kdmk), 'method' => $exam->metode,
                        'rooms' => preg_split('/\s*[,;\n]+\s*/u', $exam->ruang ?? '', -1, PREG_SPLIT_NO_EMPTY),
                        'separate' => $separate,
                    ];
                })->sortBy('separate')->values();
            $catalog[$type] = ['period' => $period->exam_period.' '.$period->tahun_akademik, 'rows' => $rows];
        }
        $type = in_array($request->query('jenis'), ExamSchedule::TYPES, true) ? $request->query('jenis') : ($latestType ?? 'UTS');
        $class = self::canonicalClass($request->query('kelas')) ?? ($catalog[$type]['rows'][0]['kelas'] ?? 'Reguler');
        $period = $catalog[$type]['period'] ?? '';
        $seo = $request->query('tab') === 'jadwal-ujian' ? [
            'title' => trim("Jadwal $type $period")." ($class) — Sistem Informasi Unindra",
            'description' => isset($catalog[$type]) ? "Jadwal ujian $type $period untuk kelas $class, beserta waktu, metode, dan ruang ujian." : "Belum ada jadwal $type.",
            'url' => route('exam.public', ['tab' => 'jadwal-ujian', 'jenis' => $type, 'kelas' => $class]),
        ] : [];

        return ['examCatalog' => $catalog, 'examType' => $type, 'examClass' => $class, 'examSeo' => $seo];
    }
}
