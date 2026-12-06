<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\ExamSchedule;
use App\Services\ExamScheduleCatalog;
use App\Services\ExamSemester;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExamScheduleController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('jenis');
        $exams = ExamSchedule::when(in_array($type, ExamSchedule::TYPES, true),
            fn ($query) => $query->where('jenis_ujian', $type))
            ->orderByDesc('tahun_akademik')->orderBy('tanggal')->orderBy('jam_mulai')
            ->orderBy('id')->paginate(30)->withQueryString();

        return view('admin.exams.index', ['exams' => $exams, 'resolver' => new ExamSemester()]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'json' => 'required_without:file|prohibits:file|nullable|string|max:2097152',
            'file' => 'required_without:json|nullable|file|extensions:json|max:2048',
            'replace_existing' => 'sometimes|boolean',
        ], [
            'required_without' => 'Tempel JSON atau pilih berkas JSON.',
            'prohibits' => 'Gunakan satu sumber: teks atau berkas JSON.',
            'file.*' => 'Pilih berkas .json dengan ukuran maksimal 2 MB.',
            'json.*' => 'Masukkan teks JSON dengan ukuran maksimal 2 MB.',
        ]);
        $input = json_decode($request->file('file')?->get() ?? $request->input('json'), true);
        if (!is_array($input)) {
            throw ValidationException::withMessages(['json' => 'Dokumen JSON tidak valid.']);
        }
        $input['exam_period'] = $input['exam_period'] ?? $input['semester'] ?? null;
        $rules = $this->periodRules() + [
            'jadwal' => 'required|array|list|min:1',
            'jadwal.*' => 'required|array:'.implode(',', array_keys($this->scheduleRules())),
        ];
        foreach ($this->scheduleRules() as $key => $rule) {
            $rules['jadwal.*.'.$key] = $rule;
        }
        foreach (is_array($input['jadwal'] ?? null) ? $input['jadwal'] : [] as $i => $row) {
            if (isset($row['kategori_kelas'])) {
                $input['jadwal'][$i]['kategori_kelas'] = ExamScheduleCatalog::canonicalClass($row['kategori_kelas']);
            }
        }
        $data = Validator::make($input, $rules, $this->messages())->validate();
        $period = Arr::except($data, ['jadwal']) + ['prodi' => 'Sistem Informasi'];
        DB::transaction(function () use ($request, $period, $data) {
            if ($request->boolean('replace_existing')) {
                $classes = collect($data['jadwal'])->pluck('kategori_kelas')->unique();
                // Match historical spellings using the same whitespace rules as the public catalog.
                $storedClasses = ExamSchedule::where($period)->distinct()->pluck('kategori_kelas')
                    ->filter(fn ($value) => $classes->containsStrict(ExamScheduleCatalog::canonicalClass($value)));
                ExamSchedule::where($period)->whereIn('kategori_kelas', $storedClasses)->delete();
            }
            $resolver = new ExamSemester();
            foreach ($data['jadwal'] as $row) {
                $row['semester'] ??= $resolver->resolve($row['mata_kuliah'], $row['kdmk']);
                ExamSchedule::create($period + $row);
            }
            AdminActivityLog::record('created', 'Jadwal Ujian', 'Import '.implode(' ', $period).' · '.count($data['jadwal']).' jadwal');
        }, 3);

        return redirect()->route('admin.exams')->with('success', 'Jadwal ujian berhasil diimpor.');
    }

    private function periodRules(): array
    {
        return [
            'jenis_ujian' => ['required', Rule::in(ExamSchedule::TYPES)],
            'tahun_akademik' => ['required', 'regex:~^\d{4}/\d{4}$~'],
            'exam_period' => 'required|string|max:255',
            'prodi' => 'sometimes|required|string|max:255',
        ];
    }

    private function scheduleRules(): array
    {
        $rules = [
            'semester' => 'nullable|integer|between:1,8',
            'kategori_kelas' => ['required', Rule::in(ExamSchedule::CLASSES)],
            'kdmk' => 'required|string|max:255',
            'mata_kuliah' => 'required|string|max:255',
            'tanggal' => 'nullable|date_format:Y-m-d',
            'jumlah_peserta' => 'nullable|integer|min:0|max:4294967295',
            'metode' => ['sometimes', Rule::in(['Luring', 'Daring', 'Jadwal Tersendiri'])],
            'ruang' => 'nullable|string|max:16000',
        ];
        foreach (['hari', 'lokasi_gedung'] as $field) {
            $rules[$field] = 'nullable|string|max:255';
        }
        foreach (['jam_mulai', 'jam_selesai'] as $field) {
            $rules[$field] = 'nullable|date_format:H:i';
        }
        return $rules;
    }

    private function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'in' => 'Pilihan untuk :attribute tidak tersedia.',
            'array' => 'Struktur :attribute tidak sesuai.',
            'list' => 'Jadwal harus berupa daftar.',
            'regex' => 'Gunakan format tahun akademik seperti 2026/2027.',
            'date_format' => 'Gunakan format :format untuk :attribute.',
            'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'min' => 'Nilai :attribute terlalu kecil.',
            'max' => 'Nilai :attribute melebihi batas.',
        ];
    }

    private function manualData(Request $request, string $bag): array
    {
        $rules = $this->periodRules() + $this->scheduleRules();
        $rules['prodi'] = 'required|string|max:255';
        $rules['metode'] = ['required', Rule::in(['Luring', 'Daring', 'Jadwal Tersendiri'])];

        if (!$request->has('exam_period')) {
            $request->merge(['exam_period' => $request->input('semester'), 'semester' => null]);
        }
        $data = $request->validateWithBag($bag, $rules, $this->messages());
        $data['semester'] ??= (new ExamSemester())->resolve($data['mata_kuliah'], $data['kdmk']);
        return $data;
    }

    public function store(Request $request)
    {
        $data = $this->manualData($request, 'examCreate');
        DB::transaction(function () use ($data) {
            $exam = ExamSchedule::create($data);
            $this->logAction('created', $exam);
        });

        return back()->with('success', 'Jadwal ujian ditambahkan.');
    }

    public function update(Request $request, ExamSchedule $examSchedule)
    {
        $data = $this->manualData($request, 'examEdit'.$examSchedule->id);
        DB::transaction(function () use ($examSchedule, $data) {
            $examSchedule->update($data);
            $this->logAction('updated', $examSchedule);
        });

        return back()->with('success', 'Jadwal ujian diperbarui.');
    }

    public function destroy(ExamSchedule $examSchedule)
    {
        DB::transaction(function () use ($examSchedule) {
            $examSchedule->delete();
            $this->logAction('deleted', $examSchedule);
        });

        return back()->with('success', 'Jadwal ujian dihapus.');
    }

    private function logAction(string $action, ExamSchedule $exam): void
    {
        AdminActivityLog::record($action, 'Jadwal Ujian', $exam->kdmk.' · '.$exam->mata_kuliah, ExamSchedule::class, $exam->id);
    }
}
