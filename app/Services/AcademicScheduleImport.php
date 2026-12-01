<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;
use stdClass;

class AcademicScheduleImport
{
    public const MAX_ROWS = 200;

    private const FIELDS = [
        'jenis' => 'type',
        'mata_kuliah' => 'course_name',
        'kode_mata_kuliah' => 'course_code',
        'dosen' => 'lecturer',
        'ruang' => 'room',
        'sks' => 'sks',
        'hari' => 'weekday',
        'jam_mulai' => 'starts_at',
        'jam_selesai' => 'ends_at',
        'catatan' => 'note',
        'urutan' => 'sort_order',
        'tanggal_sebelum_uts' => 'dates_before',
        'tanggal_sesudah_uts' => 'dates_after',
    ];

    public const TEMPLATE = <<<'JSON'
        {
          "classes": [
            {
              "kelas": "R5G",
              "jenis": "Reguler",
              "semester": 5,
              "jadwal": [
                {
                  "hari": "Senin",
                  "jam_mulai": "08:00",
                  "jam_selesai": "10:30",
                  "mata_kuliah": "Rekayasa Perangkat Lunak",
                  "dosen": "Dr. Budi Santoso, M.Kom.",
                  "ruang": "R. 402",
                  "sks": 3
                }
              ]
            }
          ]
        }
        JSON;

    public function import(int $termId, string $json, string $mode = 'skip'): array
    {
        try {
            $document = json_decode($json, false, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['json' => 'Format JSON tidak valid. Periksa tanda kutip, koma, dan kurung, lalu coba lagi.']);
        }

        $singleClass = $document instanceof stdClass
            && ! property_exists($document, 'classes')
            && property_exists($document, 'kelas')
            && property_exists($document, 'jadwal');
        $groups = $singleClass ? [$document] : ($document->classes ?? null);
        if (! is_array($groups) || $groups === []) {
            throw ValidationException::withMessages(['json' => 'JSON harus berisi daftar classes atau satu objek dengan kelas dan jadwal.']);
        }

        $rowCount = 0;
        foreach ($groups as $group) {
            $rowCount += is_array($group->jadwal ?? null) ? max(1, count($group->jadwal)) : 1;
        }
        if ($rowCount > self::MAX_ROWS) {
            throw ValidationException::withMessages(['json' => 'Maksimal '.self::MAX_ROWS.' entri per impor.']);
        }

        return AcademicSchedules::forTerm($termId, function () use ($termId, $groups, $singleClass, $mode) {
            if ($singleClass && ! property_exists($groups[0], 'semester')) {
                $groups[0] = clone $groups[0];
                $groups[0]->semester = $this->resolveSemester($termId, $groups[0]->kelas);
            }

            $report = ['saved' => 0, 'updated' => 0, 'skipped' => 0, 'missing_sks' => 0, 'conflicts' => [], 'invalid' => []];
            $written = [];
            foreach ($this->validateGroups($groups) as $entry) {
                if (isset($entry['errors'])) {
                    $report['invalid'][] = ['label' => $entry['label'], 'reasons' => $entry['errors']];

                    continue;
                }

                $semester = $entry['class']['semester'];
                $code = $entry['class']['kelas'];
                $class = DB::table('academic_classes')->where(['term_id' => $termId, 'semester' => $semester, 'code' => $code])->lockForUpdate()->first();
                $data = $entry['data'];
                $matching = $class ? $this->matchingRows($class->id, $data, $mode) : collect();
                $match = $matching->count() === 1 ? $matching->first() : null;
                $updateId = $mode === 'overwrite' && $match && ! isset($written[$match->id]) ? $match->id : null;
                $conflicts = AcademicSchedules::conflicts($termId, $class->id ?? null, $data, $updateId);
                $reasons = [];
                if ($matching->count() > 1) {
                    $reasons[] = 'Ada lebih dari satu jadwal yang cocok di kelas ini.';
                } elseif ($match && $updateId === null && ! $conflicts['class']) {
                    $reasons[] = 'Jadwal mata kuliah sudah ada pada hari yang sama.';
                }
                if ($conflicts['class']) {
                    $reasons[] = 'Waktu bertumpang tindih dengan jadwal kelas.';
                }
                if ($conflicts['lecturer']) {
                    $reasons[] = 'Dosen sudah mengajar pada waktu tersebut dalam periode yang sama.';
                }
                if ($reasons !== []) {
                    $report['conflicts'][] = ['label' => $entry['label'], 'reasons' => $reasons];
                    $report['skipped']++;

                    continue;
                }

                $dates = $entry['dates'];
                if ($updateId !== null) {
                    $data = array_diff_key($data, array_flip($entry['omitted']));
                    $dates = array_diff_key($dates, array_flip($entry['omitted_phases']));
                }

                $class ??= AcademicSchedules::openClass($termId, $semester, $code);
                $written[AcademicSchedules::save($class->id, $data, $dates, $updateId)] = true;
                $report[$updateId === null ? 'saved' : 'updated']++;
                $report['missing_sks'] += (int) ($data['sks'] === null);
            }

            return $report;
        });
    }

    private function matchingRows(int $classId, array $data, string $mode): Collection
    {
        $onDay = DB::table('academic_schedules')->where(['class_id' => $classId, 'weekday' => $data['weekday']]);
        $codeMatches = filled($data['course_code'] ?? null)
            ? (clone $onDay)->where('course_code', $data['course_code'])->limit(2)->get()
            : collect();
        if ($mode === 'skip' || $codeMatches->isNotEmpty()) {
            return $codeMatches;
        }

        $sameCourse = (clone $onDay)->where('course_name', $data['course_name']);
        $exactStart = (clone $sameCourse)->whereTime('starts_at', $data['starts_at'].':00')->limit(2)->get();
        if ($exactStart->isNotEmpty()) {
            return $exactStart;
        }

        $nameMatches = $sameCourse->limit(2)->get();
        if ($nameMatches->isNotEmpty()) {
            return $nameMatches;
        }

        return $onDay->whereTime('starts_at', '<', $data['ends_at'].':00')
            ->whereTime('ends_at', '>', $data['starts_at'].':00')
            ->limit(2)->get();
    }

    private function resolveSemester(int $termId, mixed $code): ?int
    {
        if (! is_string($code) || mb_strlen($code) > 30 || trim($code) === '') {
            return null;
        }

        $code = trim($code);
        $semesters = DB::table('academic_classes')->where(['term_id' => $termId, 'code' => $code])
            ->limit(2)->lockForUpdate()->pluck('semester');
        if ($semesters->isNotEmpty()) {
            return $semesters->count() === 1 ? (int) $semesters->first() : null;
        }

        return preg_match('/^[RS](1[0-4]|[1-9])[A-Z]+$/iD', $code, $match) ? (int) $match[1] : null;
    }

    private function validateGroups(array $groups): array
    {
        $entries = [];
        foreach ($groups as $index => $group) {
            $path = 'Kelas '.($index + 1);
            try {
                if (! $group instanceof stdClass) {
                    throw ValidationException::withMessages(['kelas' => 'Entri kelas harus berupa objek JSON.']);
                }

                $groupFields = (array) $group;
                $groupFields['semester'] = is_bool($group->semester ?? null) ? null : ($group->semester ?? null);
                $class = validator($groupFields, [
                    'kelas' => 'bail|required|string|max:30',
                    'semester' => 'bail|required|integer|between:1,14',
                    'jenis' => 'bail|nullable|string|max:40',
                ], AcademicSchedules::messages())->validate();

                if (! is_array($group->jadwal ?? null) || $group->jadwal === []) {
                    throw ValidationException::withMessages(['jadwal' => 'Jadwal harus berupa daftar dengan minimal satu baris.']);
                }
            } catch (ValidationException $exception) {
                $entries[] = ['label' => $path, 'errors' => array_merge(...array_values($exception->errors()))];

                continue;
            }

            $class['kelas'] = trim($class['kelas']);
            foreach ($group->jadwal as $number => $row) {
                $entry = ['label' => $path.' · '.$class['kelas'].' · Baris '.($number + 1), 'class' => $class];
                try {
                    [$entry['data'], $entry['dates'], $entry['omitted'], $entry['omitted_phases']] = $this->validateRow($row);
                    $entry['label'] .= ' · '.$entry['data']['course_name'];
                } catch (ValidationException $exception) {
                    $entry['errors'] = array_merge(...array_values($exception->errors()));
                }
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    private function validateRow(mixed $row): array
    {
        if (! $row instanceof stdClass) {
            throw ValidationException::withMessages(['row' => 'Baris jadwal harus berupa objek JSON.']);
        }

        $fields = (array) $row;
        $rangeFields = array_intersect_key($fields, ['jam' => true, 'waktu' => true]);
        $combinedStart = is_string($fields['jam_mulai'] ?? null)
            && preg_match('/[-–—]/u', $fields['jam_mulai']);
        if ($rangeFields !== [] || $combinedStart) {
            if (count($rangeFields) > 1 || ($rangeFields !== [] && isset($fields['jam_mulai'])) || isset($fields['jam_selesai'])) {
                throw ValidationException::withMessages(['jam' => 'Gunakan satu rentang jam atau isi jam mulai dan jam selesai secara terpisah.']);
            }

            $range = $rangeFields === [] ? $fields['jam_mulai'] : reset($rangeFields);
            if (! is_string($range) || ! preg_match('/^\s*(\d{2}:\d{2})\s*[-–—]\s*(\d{2}:\d{2})\s*$/uD', $range, $match)) {
                throw ValidationException::withMessages(['jam' => 'Rentang jam harus menggunakan format HH:MM - HH:MM.']);
            }

            $fields['jam_mulai'] = $match[1];
            $fields['jam_selesai'] = $match[2];
            unset($fields['jam'], $fields['waktu']);
        }

        $unknown = array_diff_key($fields, self::FIELDS);
        if ($unknown !== []) {
            throw ValidationException::withMessages(['row' => 'Kolom tidak dikenali: '.implode(', ', array_keys($unknown)).'.']);
        }

        $input = ['type' => 'kuliah'];
        foreach (self::FIELDS as $source => $field) {
            if (! array_key_exists($source, $fields)) {
                continue;
            }
            $value = $fields[$source];
            if (in_array($field, ['dates_before', 'dates_after'], true) && is_array($value)) {
                if (count(array_filter($value, 'is_string')) !== count($value)) {
                    throw ValidationException::withMessages([$field => 'Daftar tanggal harus berisi teks dengan format YYYY-MM-DD.']);
                }
                $value = implode("\n", $value);
            }
            // Keep malformed JSON values out of the form validator's scalar rules.
            if (is_bool($value) || is_object($value) || is_array($value)) {
                throw ValidationException::withMessages([$field => 'Nilai '.$source.' tidak valid.']);
            }
            $input[$field] = is_string($value) ? trim($value) : $value;
        }
        if (is_string($input['type'])) {
            $input['type'] = strtolower($input['type']);
        }

        [$data, $dates] = AcademicSchedules::validate($input);
        $omitted = array_diff(['course_code', 'note', 'sort_order'], array_keys($input));
        $omittedPhases = array_values(array_diff_key([
            'dates_before' => 'sebelum_uts',
            'dates_after' => 'sesudah_uts',
        ], $input));

        return [$data, $dates, $omitted, $omittedPhases];
    }
}
