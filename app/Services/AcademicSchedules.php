<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicSchedules
{
    public const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public const TYPES = ['kuliah' => 'Kuliah', 'praktikum' => 'Praktikum'];

    private const DATE_PHASES = ['dates_before' => 'sebelum_uts', 'dates_after' => 'sesudah_uts'];

    public static function fields(): array
    {
        return [
            ['name' => 'type', 'label' => 'Jenis Jadwal', 'type' => 'select', 'options' => self::TYPES, 'required' => true],
            ['name' => 'course_name', 'label' => 'Nama Mata Kuliah', 'type' => 'text', 'required' => true],
            ['name' => 'course_code', 'label' => 'Kode Mata Kuliah', 'type' => 'text'],
            ['name' => 'lecturer', 'label' => 'Dosen', 'type' => 'text'],
            ['name' => 'room', 'label' => 'Ruang', 'type' => 'text'],
            ['name' => 'sks', 'label' => 'SKS', 'type' => 'number'],
            ['name' => 'weekday', 'label' => 'Hari', 'type' => 'select', 'options' => array_combine(self::DAYS, self::DAYS), 'required' => true],
            ['name' => 'starts_at', 'label' => 'Jam Mulai', 'type' => 'time', 'required' => true],
            ['name' => 'ends_at', 'label' => 'Jam Selesai', 'type' => 'time', 'required' => true],
            ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea'],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number'],
            ['name' => 'dates_before', 'label' => 'Tanggal Sebelum UTS', 'type' => 'dates'],
            ['name' => 'dates_after', 'label' => 'Tanggal Sesudah UTS', 'type' => 'dates'],
        ];
    }

    public static function validate(array $input): array
    {
        $labels = array_column(self::fields(), 'label', 'name');
        $rules = [
            'type' => 'required|in:'.implode(',', array_keys(self::TYPES)),
            'course_name' => 'required|string|max:255',
            'course_code' => 'nullable|string|max:40',
            'lecturer' => 'nullable|string|max:255',
            'room' => 'nullable|string|max:100',
            'sks' => 'nullable|integer|between:0,20',
            'weekday' => 'required|in:'.implode(',', self::DAYS),
            'starts_at' => 'bail|required|date_format:H:i',
            'ends_at' => 'bail|required|date_format:H:i',
            'note' => 'nullable|string|max:1000',
            'sort_order' => 'nullable|integer|between:0,999999',
            'dates_before' => 'nullable|string',
            'dates_after' => 'nullable|string',
        ];
        $validator = validator($input, $rules, self::messages(), $labels);
        $dates = [];
        $validator->after(function ($validator) use ($input, &$dates) {
            if (! $validator->errors()->hasAny(['starts_at', 'ends_at']) && $input['ends_at'] <= $input['starts_at']) {
                $validator->errors()->add('ends_at', 'Jam selesai harus setelah jam mulai.');
            }

            foreach (self::DATE_PHASES as $field => $phase) {
                if ($validator->errors()->has($field)) {
                    continue;
                }
                $dates[$phase] = preg_split('/[\s,]+/', trim($input[$field] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
                $check = validator(['dates' => $dates[$phase]], ['dates' => 'max:150', 'dates.*' => 'date_format:Y-m-d']);
                if ($check->fails()) {
                    $validator->errors()->add($field, 'Isi maksimal 150 tanggal dengan format YYYY-MM-DD.');
                }
            }
        });

        $data = $validator->validate();
        unset($data['dates_before'], $data['dates_after']);
        $data['sks'] = filled($data['sks'] ?? null) ? $data['sks'] : null;
        $data['lecturer'] ??= '';
        $data['room'] ??= '';
        $data['sort_order'] ??= 0;

        return [$data, $dates];
    }

    public static function sksReminder(int $missing): ?string
    {
        return $missing > 0 ? "Jadwal tersimpan. Pengingat: {$missing} mata kuliah belum memiliki jumlah SKS." : null;
    }

    public static function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'string' => ':Attribute harus berupa teks.',
            'integer' => ':Attribute harus berupa bilangan bulat.',
            'in' => 'Pilihan :attribute tidak valid.',
            'exists' => ':Attribute tidak ditemukan.',
            'between.numeric' => ':Attribute harus antara :min dan :max.',
            'max.string' => ':Attribute maksimal :max karakter.',
            'max.file' => 'Ukuran :attribute maksimal :max KB.',
            'file' => ':Attribute harus berupa berkas yang dapat diunggah.',
            'uploaded' => ':Attribute gagal diunggah.',
            'date_format' => ':Attribute harus menggunakan format HH:MM (24 jam).',
        ];
    }

    public static function forTerm(int $termId, Closure $operation): mixed
    {
        // Serialize overlap checks and schedule writes across classes in the same period.
        return DB::transaction(function () use ($termId, $operation) {
            $term = DB::table('academic_terms')->lockForUpdate()->find($termId);
            if (! $term) {
                throw ValidationException::withMessages(['term_id' => 'Periode akademik tidak ditemukan.']);
            }

            if ($term->schedule_archived_at !== null) {
                throw ValidationException::withMessages(['term_id' => 'Jadwal pada periode arsip hanya dapat dilihat.']);
            }

            return $operation();
        }, 3);
    }

    public static function openClass(int $termId, int $semester, string $code): object
    {
        $key = ['term_id' => $termId, 'semester' => $semester, 'code' => $code];
        $query = DB::table('academic_classes')->where($key)->lockForUpdate();
        $class = $query->first();
        if ($class) {
            return $class;
        }

        DB::table('academic_classes')->upsert($key + ['created_at' => now(), 'updated_at' => now()], array_keys($key), ['term_id']);

        $class = $query->first();
        \App\Models\AdminActivityLog::record('created', 'Jadwal', 'Kelas '.$code, 'academic_classes', $class->id);

        return $class;
    }

    public static function conflicts(int $termId, ?int $classId, array $data, ?int $id = null): array
    {
        $overlapping = DB::table('academic_schedules')
            ->where('weekday', $data['weekday'])
            ->whereTime('starts_at', '<', $data['ends_at'].':00')
            ->whereTime('ends_at', '>', $data['starts_at'].':00')
            ->when($id !== null, fn ($query) => $query->where('academic_schedules.id', '!=', $id));

        return [
            'class' => $classId !== null && (clone $overlapping)->where('class_id', $classId)->exists(),
            'lecturer' => filled($data['lecturer']) && $overlapping
                ->join('academic_classes', 'academic_classes.id', '=', 'academic_schedules.class_id')
                ->where('academic_classes.term_id', $termId)
                ->where('academic_schedules.lecturer', $data['lecturer'])
                ->exists(),
        ];
    }

    public static function save(int $classId, array $data, array $dates, ?int $id = null): int
    {
        $data['class_id'] = $classId;
        $data['updated_at'] = now();

        $before = $id === null ? null : DB::table('academic_schedules')->lockForUpdate()->find($id);
        $readDates = fn ($scheduleId) => DB::table('academic_schedule_dates')->where('schedule_id', $scheduleId)
            ->orderBy('phase')->orderBy('meeting_date')->get(['phase', 'meeting_date'])->map(fn ($row) => (array) $row)->all();
        if ($before) {
            $before->dates = $readDates($id);
        }

        if ($id === null) {
            $id = DB::table('academic_schedules')->insertGetId($data + ['created_at' => now()]);
        } else {
            DB::table('academic_schedules')->where('id', $id)->update($data);
            DB::table('academic_schedule_dates')->where('schedule_id', $id)->whereIn('phase', array_keys($dates))->delete();
        }

        foreach ($dates as $phase => $meetingDates) {
            foreach (array_unique($meetingDates) as $meetingDate) {
                DB::table('academic_schedule_dates')->insert([
                    'schedule_id' => $id,
                    'phase' => $phase,
                    'meeting_date' => $meetingDate,
                ]);
            }
        }

        $after = DB::table('academic_schedules')->find($id);
        $after->dates = $readDates($id);
        AdminTableActivity::record('academic_schedules', 'Jadwal', $before, $after);

        return $id;
    }

    public static function editValues(object $schedule): object
    {
        $dates = DB::table('academic_schedule_dates')->where('schedule_id', $schedule->id)
            ->orderBy('meeting_date')->get()->groupBy('phase');
        foreach (self::DATE_PHASES as $field => $phase) {
            $schedule->{$field} = $dates->get($phase, collect())->pluck('meeting_date')->implode("\n");
        }
        $schedule->starts_at = substr($schedule->starts_at, 0, 5);
        $schedule->ends_at = substr($schedule->ends_at, 0, 5);

        return $schedule;
    }
}
