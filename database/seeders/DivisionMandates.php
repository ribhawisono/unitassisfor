<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

class DivisionMandates
{
    public const DEFAULTS = [
        'psdm' => [
            'full_name' => 'Divisi Pengembangan Sumber Daya Manusia',
            'tupoksi' => "Mengelola proses perekrutan dan pembinaan anggota baru.\n"
                ."Menyediakan sarana pengembangan diri bagi anggota.\n"
                ."Menyelenggarakan kokurikuler.\n"
                ."Membentuk kader yang berkomitmen dan siap melanjutkan kepengurusan.",
        ],
        'komwira' => [
            'full_name' => 'Divisi Komunikasi, Media, dan Wirausaha',
            'tupoksi' => "Menyampaikan informasi organisasi kepada anggota maupun pihak luar.\n"
                ."Mengelola media sosial dan platform komunikasi organisasi.\n"
                ."Membuat konten publikasi (poster, berita, dokumentasi).\n"
                ."Membangun jaringan komunikasi dengan mahasiswa dan organisasi lain.\n"
                ."Mendokumentasikan seluruh kegiatan organisasi.\n"
                ."Merancang program usaha untuk mendukung dana organisasi.\n"
                ."Mengelola kegiatan kewirausahaan secara berkelanjutan.",
        ],
        'pppm' => [
            'full_name' => 'Divisi Penelitian, Pengembangan, dan Pengabdian Masyarakat',
            'tupoksi' => "Mengembangkan inovasi berbasis teknologi dan Sistem Informasi.\n"
                ."Melakukan kajian terhadap isu-isu teknologi, pendidikan, dan masyarakat.\n"
                ."Menyelenggarakan seminar, diskusi ilmiah, atau forum akademik.\n"
                ."Merancang dan melaksanakan kegiatan pengabdian kepada masyarakat.\n"
                ."Berkolaborasi dengan instansi, sekolah, atau komunitas dalam program sosial dan edukasi.\n"
                ."Melakukan evaluasi serta dokumentasi hasil penelitian dan pengabdian masyarakat.",
        ],
    ];

    public static function backfill(): void
    {
        foreach (self::DEFAULTS as $slug => $fields) {
            foreach ($fields as $field => $value) {
                DB::table('divisions')->where('slug', $slug)
                    ->where(fn ($query) => $query->whereNull($field)->orWhereRaw("TRIM($field) = ''"))
                    ->update([$field => $value]);
            }
        }
    }
}
