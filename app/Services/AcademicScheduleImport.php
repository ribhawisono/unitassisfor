<?php

namespace App\Services;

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

    public function import(int $termId, string $json): array
    {
        try {
            $document = json_decode($json, false, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages(['json' => 'Format JSON tidak valid. Periksa tanda kutip, koma, dan kurung, lalu coba lagi.']);
        }

        $groups = $document instanceof stdClass ? ($document->classes ?? null) : null;
        if (! is_array($groups) || $groups === []) {
            throw ValidationException::withMessages(['json' => 'JSON harus berisi daftar classes dengan minimal satu kelas.']);
        }

        $rowCount = 0;
        foreach ($groups as $group) {
            $rowCount += is_array($group->jadwal ?? null) ? max(1, count($group->jadwal)) : 1;
        }
        if ($rowCount > self::MAX_ROWS) {
            throw ValidationException::withMessages(['json' => 'Maksimal '.self::MAX_ROWS.' entri per impor.']);
        }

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
                    [$entry['data'], $entry['dates']] = $this->validateRow($row);
                    $entry['label'] .= ' · '.$entry['data']['course_name'];
                } catch (ValidationException $exception) {
                    $entry['errors'] = array_merge(...array_values($exception->errors()));
                }
                $entries[] = $entry;
            }
        }

        return AcademicSchedules::forTerm($termId, function () use ($termId, $entries) {
            $report = ['saved' => 0, 'conflicts' => [], 'invalid' => []];
            foreach ($entries as $entry) {
                if (isset($entry['errors'])) {
                    $report['invalid'][] = ['label' => $entry['label'], 'reasons' => $entry['errors']];

                    continue;
                }

                $semester = $entry['class']['semester'];
                $code = $entry['class']['kelas'];
                $class = DB::table('academic_classes')->where(['term_id' => $termId, 'semester' => $semester, 'code' => $code])->lockForUpdate()->first();
                $conflicts = AcademicSchedules::conflicts($termId, $class->id ?? null, $entry['data']);
                $reasons = [];
                if ($conflicts['class']) {
                    $reasons[] = 'Waktu bertumpang tindih dengan jadwal kelas.';
                }
                if ($conflicts['lecturer']) {
                    $reasons[] = 'Dosen sudah mengajar pada waktu tersebut dalam periode yang sama.';
                }
                if ($reasons !== []) {
                    $report['conflicts'][] = ['label' => $entry['label'], 'reasons' => $reasons];

                    continue;
                }

                $class ??= AcademicSchedules::openClass($termId, $semester, $code);
                AcademicSchedules::save($class->id, $entry['data'], $entry['dates']);
                $report['saved']++;
            }

            return $report;
        });
    }

    private function validateRow(mixed $row): array
    {
        if (! $row instanceof stdClass) {
            throw ValidationException::withMessages(['row' => 'Baris jadwal harus berupa objek JSON.']);
        }

        $unknown = array_diff_key((array) $row, self::FIELDS);
        if ($unknown !== []) {
            throw ValidationException::withMessages(['row' => 'Kolom tidak dikenali: '.implode(', ', array_keys($unknown)).'.']);
        }

        $input = ['type' => 'kuliah'];
        foreach (self::FIELDS as $source => $field) {
            if (! property_exists($row, $source)) {
                continue;
            }
            $value = $row->{$source};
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

        return AcademicSchedules::validate($input);
    }
}
