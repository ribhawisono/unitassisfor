<?php

namespace App\Http\Controllers;

use App\Services\AcademicPeriods;
use App\Services\AcademicScheduleImport;
use App\Services\AcademicSchedules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicScheduleWorkspaceController extends Controller
{
    public const MAX_BATCH = 20;

    public const ROLLOVER_CONFIRMATION = 'GANTI PERIODE';

    public function open(Request $request)
    {
        $data = $request->validateWithBag('workspace', [
            'term_id' => 'nullable|integer|exists:academic_terms,id',
            'semester' => 'required|integer|between:1,8',
            'code' => 'required|string|max:30',
        ], AcademicSchedules::messages(), ['term_id' => 'periode akademik', 'code' => 'kode kelas']);

        try {
            $class = AcademicPeriods::forCurrent($data['term_id'] ?? null, function ($term) use ($data) {
                $classMap = AcademicPeriods::classMap($term->term, $term->cohort_classes);
                if (! in_array($data['code'], $classMap[$data['semester']] ?? [], true)) {
                    throw ValidationException::withMessages(['code' => 'Pilih kelas yang tersedia pada semester aktif.']);
                }

                return AcademicSchedules::openClass($term->id, $data['semester'], $data['code']);
            });
        } catch (ValidationException $exception) {
            throw $exception->errorBag('workspace');
        }

        return redirect()->route('admin.academic.workspace.show', $class->id);
    }

    public function rollover(Request $request)
    {
        $data = $request->validateWithBag('rollover', [
            'term_id' => 'nullable|integer|exists:academic_terms,id',
            'rollover_confirmed' => 'accepted',
            'rollover_confirmation_phrase' => ['required', 'string', 'in:'.self::ROLLOVER_CONFIRMATION],
        ], [
            'rollover_confirmed.accepted' => 'Centang kotak konfirmasi untuk mengganti periode.',
            'rollover_confirmation_phrase.*' => 'Ketik GANTI PERIODE persis seperti yang ditampilkan.',
        ] + AcademicSchedules::messages(), ['term_id' => 'periode akademik']);

        try {
            $parity = AcademicPeriods::forCurrent($data['term_id'] ?? null, AcademicPeriods::rollOver(...));
        } catch (ValidationException $exception) {
            throw $exception->errorBag('rollover');
        }

        return redirect()->route('admin.academic.schedules')
            ->with('success', 'Periode '.ucfirst($parity).' aktif. Jadwal periode sebelumnya telah diarsipkan.');
    }

    public function restore(Request $request, int $periodId)
    {
        $data = $request->validateWithBag('restore', [
            'term_id' => 'nullable|integer|exists:academic_terms,id',
            'restore_confirmed' => 'accepted',
        ], ['restore_confirmed.accepted' => 'Konfirmasi pemulihan periode sebelum melanjutkan.']
            + AcademicSchedules::messages(), ['term_id' => 'periode akademik']);

        try {
            $period = AcademicPeriods::restore($data['term_id'] ?? null, $periodId);
        } catch (ValidationException $exception) {
            throw $exception->errorBag('restore')
                ->redirectTo(route('admin.academic.schedules', ['panel' => 'archive']));
        }

        return redirect()->route('admin.academic.schedules')
            ->with('success', 'Periode '.ucfirst($period->term).' '.$period->academic_year.' kembali aktif. Jadwal periode sebelumnya tersimpan di Arsip Periode.');
    }

    public function show(Request $request, int $classId)
    {
        $class = $this->findClass($classId);
        $term = DB::table('academic_terms')->find($class->term_id);
        abort_if($term === null, 404);
        $rows = $this->schedules($classId)->get()->sortBy([
            fn ($a, $b) => array_search($a->weekday, AcademicSchedules::DAYS, true) <=> array_search($b->weekday, AcademicSchedules::DAYS, true),
            fn ($a, $b) => strcmp($a->starts_at, $b->starts_at),
            fn ($a, $b) => $a->id <=> $b->id,
        ]);
        $edit = $term->schedule_archived_at === null ? $request->integer('edit') : 0;
        $editing = $edit > 0 ? $this->schedules($classId)->find($edit) : null;
        abort_if($edit > 0 && $editing === null, 404);

        return view('admin.academic.workspace', [
            'class' => $class,
            'term' => $term,
            'rows' => $rows,
            'edit' => $editing ? AcademicSchedules::editValues($editing) : null,
            'fields' => AcademicSchedules::fields(),
            'maxBatch' => self::MAX_BATCH,
        ]);
    }

    public function store(Request $request, int $classId)
    {
        $class = $this->findClass($classId);
        $rows = $request->validateWithBag('workspaceBatch', [
            'rows' => 'required|array|list|min:1|max:'.self::MAX_BATCH,
            'rows.*' => 'required|array',
        ], [
            'rows.required' => 'Tambahkan minimal satu baris jadwal.',
            'rows.array' => 'Format daftar jadwal tidak valid.',
            'rows.list' => 'Format daftar jadwal tidak valid.',
            'rows.min' => 'Tambahkan minimal satu baris jadwal.',
            'rows.max' => 'Maksimal '.self::MAX_BATCH.' baris jadwal per penyimpanan.',
            'rows.*.required' => 'Baris jadwal wajib diisi.',
            'rows.*.array' => 'Format baris jadwal tidak valid.',
        ])['rows'];

        $validated = [];
        $errors = [];
        foreach ($rows as $index => $row) {
            try {
                $validated[] = AcademicSchedules::validate($row);
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $field => $messages) {
                    $errors["rows.$index.$field"] = $messages;
                }
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors)
                ->errorBag('workspaceBatch')
                ->redirectTo(route('admin.academic.workspace.show', $classId).'#batch-title');
        }

        $warnings = AcademicSchedules::forTerm($class->term_id, function () use ($class, $validated) {
            $current = $this->findClass($class->id, $class->term_id);
            $warnings = [];
            foreach ($validated as $index => [$data, $dates]) {
                if (in_array(true, AcademicSchedules::conflicts($current->term_id, $current->id, $data), true)) {
                    $warnings[] = $index + 1;
                }
                AcademicSchedules::save($current->id, $data, $dates);
            }

            return $warnings;
        });

        return redirect()->route('admin.academic.workspace.show', $classId)
            ->with('reminder', AcademicSchedules::sksReminder(count(array_filter($validated, fn ($row) => $row[0]['sks'] === null))))
            ->with('success', count($validated).' jadwal berhasil disimpan untuk kelas '.$class->code.'.')
            ->with('warning', $warnings === [] ? null : 'Baris '.implode(', ', $warnings).' bertumpang tindih dengan jadwal kelas atau dosen.');
    }

    public function update(Request $request, int $classId, int $scheduleId)
    {
        $class = $this->findClass($classId);
        abort_unless($this->schedules($classId)->find($scheduleId), 404);
        try {
            [$data, $dates] = AcademicSchedules::validate($request->all());
        } catch (ValidationException $exception) {
            throw $exception->errorBag('workspaceEdit')
                ->redirectTo(route('admin.academic.workspace.show', ['classId' => $classId, 'edit' => $scheduleId]).'#edit-jadwal');
        }
        $conflicts = AcademicSchedules::forTerm($class->term_id, function () use ($class, $scheduleId, $data, $dates) {
            $current = $this->findClass($class->id, $class->term_id);
            abort_unless($this->schedules($current->id)->lockForUpdate()->find($scheduleId), 404);
            $conflicts = AcademicSchedules::conflicts($current->term_id, $current->id, $data, $scheduleId);
            AcademicSchedules::save($current->id, $data, $dates, $scheduleId);

            return $conflicts;
        });

        return redirect()->route('admin.academic.workspace.show', $classId)
            ->with('reminder', AcademicSchedules::sksReminder((int) ($data['sks'] === null)))
            ->with('success', 'Jadwal berhasil diperbarui.')
            ->with('warning', in_array(true, $conflicts, true) ? 'Jadwal bertumpang tindih dengan jadwal kelas atau dosen.' : null);
    }

    public function delete(int $classId, int $scheduleId)
    {
        $class = $this->findClass($classId);
        AcademicSchedules::forTerm($class->term_id, function () use ($class, $scheduleId) {
            $current = $this->findClass($class->id, $class->term_id);
            abort_unless($this->schedules($current->id)->where('id', $scheduleId)->exists(), 404);
            \App\Services\AdminTableActivity::delete('academic_schedules', 'Jadwal', $scheduleId);
        });

        return redirect()->route('admin.academic.workspace.show', $classId)->with('success', 'Jadwal berhasil dihapus.');
    }

    public function import(Request $request, AcademicScheduleImport $importer)
    {
        $data = $request->validateWithBag('import', [
            'import_term_id' => 'nullable|integer|exists:academic_terms,id',
            'conflict_mode' => 'nullable|in:skip,overwrite',
            'json' => 'required_without:json_file|nullable|string|max:262144',
            'json_file' => 'nullable|file|max:256',
        ], AcademicSchedules::messages() + ['required_without' => 'Tempel JSON atau pilih berkas JSON.'], [
            'import_term_id' => 'periode akademik', 'conflict_mode' => 'cara menangani jadwal yang sudah ada', 'json' => 'JSON', 'json_file' => 'berkas JSON',
        ]);

        try {
            if ($request->hasFile('json_file') && filled($data['json'] ?? null)) {
                throw ValidationException::withMessages(['json' => 'Pilih satu sumber saja: teks JSON atau berkas JSON.']);
            }
            $json = $request->file('json_file')?->get() ?? $data['json'];
            $report = AcademicPeriods::forCurrent($data['import_term_id'] ?? null, fn ($term) => $importer->import(
                $term->id, $json, $data['conflict_mode'] ?? 'skip',
            ));
        } catch (ValidationException $exception) {
            throw $exception->errorBag('import');
        }

        return redirect()->route('admin.academic.schedules', ['panel' => 'import'])->with('scheduleImportReport', $report);
    }

    private function findClass(int $id, ?int $lockedTermId = null): object
    {
        $query = DB::table('academic_classes');
        if ($lockedTermId !== null) {
            $query->where('term_id', $lockedTermId)->lockForUpdate();
        }
        $class = $query->find($id);
        abort_if($class === null, 404);

        return $class;
    }

    private function schedules(int $classId)
    {
        return DB::table('academic_schedules')->where('class_id', $classId);
    }
}
