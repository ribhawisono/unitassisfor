<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\ExamSchedule;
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

        return view('admin.exams.index', compact('exams'));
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
        $rules = [
            'jenis_ujian' => ['required', Rule::in(ExamSchedule::TYPES)],
            'tahun_akademik' => ['required', 'regex:~^\d{4}/\d{4}$~'],
            'semester' => 'required|string|max:255',
            'prodi' => 'sometimes|required|string|max:255',
            'jadwal' => 'required|array|list|min:1',
            'jadwal.*' => 'required|array:kategori_kelas,lokasi_gedung,hari,tanggal,jam_mulai,jam_selesai,kdmk,mata_kuliah,jumlah_peserta,metode,ruang',
            'jadwal.*.kategori_kelas' => ['required', Rule::in(ExamSchedule::CLASSES)],
            'jadwal.*.kdmk' => 'required|string|max:255',
            'jadwal.*.mata_kuliah' => 'required|string|max:255',
            'jadwal.*.tanggal' => 'nullable|date_format:Y-m-d',
            'jadwal.*.jumlah_peserta' => 'nullable|integer|min:0|max:4294967295',
            'jadwal.*.metode' => ['sometimes', Rule::in(['Luring', 'Daring', 'Jadwal Tersendiri'])],
            'jadwal.*.ruang' => 'nullable|string|max:16000',
        ];
        foreach (['hari', 'lokasi_gedung'] as $field) {
            $rules['jadwal.*.'.$field] = 'nullable|string|max:255';
        }
        foreach (['jam_mulai', 'jam_selesai'] as $field) {
            $rules['jadwal.*.'.$field] = 'nullable|date_format:H:i';
        }
        $data = Validator::make($input, $rules, [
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
        ])->validate();
        $period = Arr::except($data, ['jadwal']) + ['prodi' => 'Sistem Informasi'];
        DB::transaction(function () use ($request, $period, $data) {
            if ($request->boolean('replace_existing')) {
                ExamSchedule::where($period)->delete();
            }
            foreach ($data['jadwal'] as $row) {
                ExamSchedule::create($period + $row);
            }
            AdminActivityLog::record('created', 'Jadwal Ujian', 'Import '.implode(' ', $period).' · '.count($data['jadwal']).' jadwal');
        }, 3);

        return redirect()->route('admin.exams')->with('success', 'Jadwal ujian berhasil diimpor.');
    }

    public function destroy(ExamSchedule $exam)
    {
        $exam->delete();

        return back()->with('success', 'Jadwal ujian dihapus.');
    }
}
