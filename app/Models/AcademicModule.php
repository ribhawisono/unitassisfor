<?php

namespace App\Models;

use App\Traits\LogsAdminActivity;

use App\Services\ContentMigration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AcademicModule extends Model
{
    use LogsAdminActivity;

    protected function activityModule(): string
    {
        return 'Modul Akademik';
    }

    protected $primaryKey = 'semester';

    public $incrementing = false;

    protected $fillable = ['semester', 'module_path'];

    public static function curriculum(): array
    {
        if (ContentMigration::imported('kurikulum') || DB::table('academic_courses')->exists()) {
            $courses = DB::table('academic_courses')->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get()->groupBy('semester');
            $curriculum = collect(range(1, 8))->map(fn ($semester) => ['semester' => $semester, 'courses' => $courses->get($semester, collect())->map(fn ($c) => ['code' => $c->code, 'name' => $c->name, 'teori' => $c->teori_sks, 'praktikum' => $c->praktikum_sks, 'praktek' => $c->praktek_sks, 'total_sks' => $c->total_sks])->all()])->all();
        } else {
            $curriculum = ContentMigration::legacy('kurikulum');
        }
        $paths = self::pluck('module_path', 'semester');

        // Module file metadata remains independent of course publication and ordering.
        foreach ($curriculum as &$semester) {
            $semester['module_path'] = $paths->get($semester['semester']);
        }

        return $curriculum;
    }

    public static function uploadLimitKb(): int
    {
        $phpFileLimit = ini_parse_quantity(ini_get('upload_max_filesize'));
        $phpPostLimit = ini_parse_quantity(ini_get('post_max_size'));
        $limits = [9 * 1024];

        if ($phpFileLimit > 0) {
            $limits[] = intdiv($phpFileLimit, 1024);
        }

        if ($phpPostLimit > 0) {
            // Leave room for multipart headers and form fields.
            $limits[] = max(0, intdiv($phpPostLimit, 1024) - 64);
        }

        return min($limits);
    }
}
