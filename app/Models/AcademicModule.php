<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicModule extends Model
{
    protected $primaryKey = 'semester';

    public $incrementing = false;

    protected $fillable = ['semester', 'module_path'];

    public static function curriculum(): array
    {
        $curriculum = json_decode(file_get_contents(base_path('data/kurikulum.json')), true, flags: JSON_THROW_ON_ERROR);
        $paths = self::pluck('module_path', 'semester');

        // Course details remain static. The database owns all mutable file references.
        foreach ($curriculum as &$semester) {
            $semester['module_path'] = $paths->get($semester['semester']);
        }

        return $curriculum;
    }

    public static function uploadLimitKb(): int
    {
        $phpFileLimit = ini_parse_quantity(ini_get('upload_max_filesize'));
        $phpPostLimit = ini_parse_quantity(ini_get('post_max_size'));
        $limits = [200 * 1024];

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
