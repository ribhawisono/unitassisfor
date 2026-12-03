<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicPeriods
{
    public static function published(bool $includeShort = false): ?object
    {
        return DB::table('academic_terms')
            ->whereNull('schedule_archived_at')
            ->when(! $includeShort, fn ($query) => $query->whereIn('term', ['ganjil', 'genap']))
            ->where('published_at', '<=', now())
            ->orderByRaw('case when cohort_classes is null then 1 else 0 end')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
    }

    public static function current(): ?object
    {
        return self::published() ?? DB::table('academic_terms')
            ->whereNull('schedule_archived_at')
            ->whereIn('term', ['ganjil', 'genap'])
            ->whereNull('published_at')
            ->orderByDesc('academic_year')
            ->orderBy('term')
            ->first();
    }

    public static function classMap(string $parity, ?string $stored = null): array
    {
        if ($stored !== null) {
            return json_decode($stored, true, flags: JSON_THROW_ON_ERROR);
        }

        $classes = [];
        foreach ($parity === 'genap' ? [2, 4, 6, 8] : [1, 3, 5, 7] as $semester) {
            $classes[$semester] = self::standardClasses($semester, in_array($semester, [5, 6], true));
        }

        return $classes;
    }

    private static function standardClasses(int $semester, bool $extra = false): array
    {
        return [
            ...array_map(fn ($letter) => "R{$semester}{$letter}", range('A', 'I')),
            "S{$semester}A",
            "S{$semester}B",
            ...($extra ? ["S{$semester}C"] : []),
        ];
    }

    public static function forCurrent(?int $expectedId, Closure $operation): mixed
    {
        return DB::transaction(function () use ($expectedId, $operation) {
            if ($expectedId === null && self::current() === null) {
                $legacy = SiteSettings::legacy('jadwal');
                $legacyKey = ['academic_year' => $legacy['tahun_ajaran'], 'term' => strtolower($legacy['semester_berjalan'])];
                if (DB::table('academic_terms')->where($legacyKey)->exists()) {
                    throw ValidationException::withMessages(['term_id' => 'Belum ada periode Ganjil atau Genap yang aktif.']);
                }

                app(LegacyAcademicImporter::class)->importSchedules();
                DB::table('academic_terms')->insertOrIgnore($legacyKey + [
                    'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $expectedId = self::current()?->id;
            }

            $term = $expectedId === null ? null : DB::table('academic_terms')->lockForUpdate()->find($expectedId);
            if (! $term || $term->schedule_archived_at !== null || self::current()?->id !== $term->id) {
                throw ValidationException::withMessages(['term_id' => 'Periode aktif telah berubah. Muat ulang halaman dan coba lagi.']);
            }

            return $operation($term);
        }, 3);
    }

    public static function rollOver(object $term): string
    {
        $nextParity = $term->term === 'genap' ? 'ganjil' : 'genap';
        $oldMap = self::classMap($term->term, $term->cohort_classes);
        $nextMap = $nextParity === 'ganjil' ? [1 => self::standardClasses(1)] : [];
        foreach ($oldMap as $semester => $codes) {
            if ($semester < 8) {
                $nextMap[$semester + 1] = array_map(
                    fn ($code) => $code[0].($semester + 1).substr($code, 2),
                    $codes,
                );
            }
        }

        $year = $nextParity === 'ganjil' ? self::nextAcademicYear($term->academic_year) : $term->academic_year;
        if ($year === null) {
            throw ValidationException::withMessages(['term_id' => 'Gunakan format tahun akademik seperti 2026/2027 sebelum mengganti periode.']);
        }

        $periods = DB::table('academic_terms');
        $next = (clone $periods)->where(['academic_year' => $year, 'term' => $nextParity])->lockForUpdate()->first();
        if ($next && $next->schedule_archived_at !== null) {
            throw ValidationException::withMessages(['term_id' => 'Periode tujuan sudah ada di Arsip Periode. Pilih Pulihkan Periode Ini untuk mengaktifkannya.']);
        }

        if ($next && DB::table('academic_schedules')
            ->join('academic_classes', 'academic_classes.id', '=', 'academic_schedules.class_id')
            ->where('academic_classes.term_id', $next->id)
            ->lockForUpdate()
            ->first(['academic_schedules.id'])) {
            throw ValidationException::withMessages(['term_id' => 'Periode tujuan sudah memiliki jadwal. Data periode tujuan harus tetap tersimpan.']);
        }

        self::archive($term);
        $attributes = [
            'cohort_classes' => json_encode($nextMap, JSON_THROW_ON_ERROR),
            'published_at' => now(),
            'updated_at' => now(),
        ];
        if ($next) {
            $periods->where('id', $next->id)->update($attributes);
        } else {
            $periods->insert($attributes + ['academic_year' => $year, 'term' => $nextParity, 'created_at' => now()]);
        }

        \App\Models\AdminActivityLog::record('updated', 'Jadwal', 'Pergantian periode akademik', 'academic_terms', $term->id,
            ['periode' => ['old' => $term->academic_year.' '.$term->term, 'new' => $year.' '.$nextParity]]);

        return $nextParity;
    }

    public static function nextAcademicYear(string $year): ?string
    {
        if (! preg_match('~^(\d{4})\s*[/\-–]\s*(\d{4})$~uD', $year, $years)) {
            return null;
        }

        return ($years[1] + 1).'/'.($years[2] + 1);
    }

    public static function restore(?int $currentId, int $periodId): object
    {
        $restore = function (?object $current) use ($periodId) {
            $period = DB::table('academic_terms')->lockForUpdate()->find($periodId);
            if (! $period || $period->schedule_archived_at === null) {
                throw ValidationException::withMessages(['period' => 'Periode tersebut sudah tidak ada di Arsip Periode.']);
            }

            if ($current) {
                self::archive($current);
            }
            DB::table('academic_terms')->where('id', $period->id)->update([
                'cohort_classes' => $period->cohort_classes ?? json_encode(self::classMap($period->term), JSON_THROW_ON_ERROR),
                'schedule_archived_at' => null,
                'published_at' => now(),
                'updated_at' => now(),
            ]);

            \App\Models\AdminActivityLog::record('restored', 'Jadwal', 'Periode '.$period->academic_year.' '.$period->term,
                'academic_terms', $periodId, ['schedule_archived_at' => ['old' => $period->schedule_archived_at, 'new' => null]]);

            return $period;
        };

        if ($currentId !== null) {
            return self::forCurrent($currentId, $restore);
        }

        return DB::transaction(function () use ($restore) {
            // Serialize recovery when there is no active period to lock.
            DB::table('academic_terms')->orderBy('id')->lockForUpdate()->first();
            if (self::current() !== null) {
                throw ValidationException::withMessages(['term_id' => 'Periode aktif telah berubah. Muat ulang halaman dan coba lagi.']);
            }

            return $restore(null);
        }, 3);
    }

    private static function archive(object $period): void
    {
        DB::table('academic_terms')->where('id', $period->id)->update([
            'cohort_classes' => $period->cohort_classes ?? json_encode(self::classMap($period->term), JSON_THROW_ON_ERROR),
            'schedule_archived_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
