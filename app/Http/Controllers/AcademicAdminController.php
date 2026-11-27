<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicAdminController extends Controller
{
    private array $tables = [
        'terms' => ['academic_terms', 'Periode Akademik'],
        'classes' => ['academic_classes', 'Kelas'],
        'schedules' => ['academic_schedules', 'Jadwal Akademik'],
        'timelines' => ['academic_timelines', 'Kalender Akademik'],
        'groups' => ['academic_group_links', 'Grup Mahasiswa'],
        'faqs' => ['faqs', 'FAQ'],
    ];

    public function index(Request $request, string $kind)
    {
        abort_unless(isset($this->tables[$kind]), 404);

        [$table, $title] = $this->tables[$kind];
        $fields = $this->fieldsFor($kind);
        $query = DB::table($table);

        if ($kind === 'schedules') {
            if ($request->integer('term') > 0) {
                $classIds = DB::table('academic_classes')
                    ->where('term_id', $request->integer('term'))
                    ->select('id');
                $query->whereIn('class_id', $classIds);
            }

            if ($request->integer('class') > 0) {
                $query->where('class_id', $request->integer('class'));
            }

            if (in_array($request->query('type'), ['kuliah', 'praktikum'], true)) {
                $query->where('type', $request->query('type'));
            }

            $query->leftJoin('academic_classes as classes', 'classes.id', '=', 'academic_schedules.class_id')
                ->leftJoin('academic_terms as terms', 'terms.id', '=', 'classes.term_id')
                ->select([
                    'academic_schedules.*',
                    'classes.code as class_code',
                    'classes.semester as class_semester',
                    'terms.academic_year',
                    'terms.term as academic_term',
                ]);
        }

        $rows = $query->orderByDesc($table.'.id')->paginate(20)->withQueryString();

        if ($kind === 'schedules') {
            $dates = DB::table('academic_schedule_dates')
                ->whereIn('schedule_id', $rows->getCollection()->pluck('id'))
                ->orderBy('meeting_date')
                ->get()
                ->groupBy(['schedule_id', 'phase']);

            $rows->getCollection()->transform(function ($row) use ($dates) {
                $row->dates_before = $dates->get($row->id, collect())->get('sebelum_uts', collect())->pluck('meeting_date')->implode("\n");
                $row->dates_after = $dates->get($row->id, collect())->get('sesudah_uts', collect())->pluck('meeting_date')->implode("\n");
                $row->starts_at = substr((string) $row->starts_at, 0, 5);
                $row->ends_at = substr((string) $row->ends_at, 0, 5);

                return $row;
            });
        }

        $edit = null;
        if ($request->integer('edit') > 0) {
            $edit = DB::table($table)->find($request->integer('edit'));
            abort_if($edit === null, 404);

            if ($kind === 'schedules') {
                $edit->dates_before = DB::table('academic_schedule_dates')
                    ->where('schedule_id', $edit->id)
                    ->where('phase', 'sebelum_uts')
                    ->orderBy('meeting_date')
                    ->pluck('meeting_date')
                    ->implode("\n");
                $edit->dates_after = DB::table('academic_schedule_dates')
                    ->where('schedule_id', $edit->id)
                    ->where('phase', 'sesudah_uts')
                    ->orderBy('meeting_date')
                    ->pluck('meeting_date')
                    ->implode("\n");
                $edit->starts_at = substr((string) $edit->starts_at, 0, 5);
                $edit->ends_at = substr((string) $edit->ends_at, 0, 5);
            }

            if ($kind === 'terms' && $edit->published_at) {
                $edit->published_at = str_replace(' ', 'T', substr($edit->published_at, 0, 16));
            }
        }

        $terms = DB::table('academic_terms')->orderByDesc('id')->get();
        $classes = DB::table('academic_classes')->orderBy('semester')->orderBy('code')->get();
        $createMode = $request->boolean('create');
        $initialForm = $edit ? (array) $edit : [];
        foreach ($fields as $field) {
            if (old($field['name']) !== null) {
                $initialForm[$field['name']] = old($field['name']);
            }
        }
        $initialForm = (object) $initialForm;
        $storeUrl = route('admin.academic.store', $kind);
        $updateUrl = route('admin.academic.update', [$kind, '__ID__']);

        return view('admin.academic.index', compact(
            'kind',
            'title',
            'rows',
            'terms',
            'classes',
            'edit',
            'createMode',
            'fields',
            'initialForm',
            'storeUrl',
            'updateUrl'
        ));
    }

    private function fieldsFor(string $kind): array
    {
        return match ($kind) {
            'terms' => [
                ['name' => 'academic_year', 'label' => 'Tahun Akademik', 'type' => 'text', 'required' => true],
                ['name' => 'term', 'label' => 'Jenis Semester', 'type' => 'select', 'options' => ['ganjil' => 'Ganjil', 'genap' => 'Genap', 'pendek' => 'Pendek'], 'required' => true],
                ['name' => 'published_at', 'label' => 'Waktu Publikasi Jadwal', 'type' => 'datetime-local'],
            ],
            'classes' => [
                ['name' => 'term_id', 'label' => 'Periode Akademik', 'type' => 'terms', 'required' => true],
                ['name' => 'semester', 'label' => 'Semester', 'type' => 'number', 'required' => true],
                ['name' => 'code', 'label' => 'Kode Kelas', 'type' => 'text', 'required' => true],
                ['name' => 'cohort_year', 'label' => 'Angkatan', 'type' => 'number'],
            ],
            'schedules' => [
                ['name' => 'class_id', 'label' => 'Kelas', 'type' => 'classes', 'required' => true],
                ['name' => 'type', 'label' => 'Jenis Jadwal', 'type' => 'select', 'options' => ['kuliah' => 'Kuliah', 'praktikum' => 'Praktikum'], 'required' => true],
                ['name' => 'course_name', 'label' => 'Nama Mata Kuliah', 'type' => 'text', 'required' => true],
                ['name' => 'course_code', 'label' => 'Kode Mata Kuliah', 'type' => 'text'],
                ['name' => 'lecturer', 'label' => 'Dosen', 'type' => 'text'],
                ['name' => 'room', 'label' => 'Ruang', 'type' => 'text'],
                ['name' => 'sks', 'label' => 'SKS', 'type' => 'number', 'required' => true],
                ['name' => 'weekday', 'label' => 'Hari', 'type' => 'select', 'options' => array_combine(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'], ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']), 'required' => true],
                ['name' => 'starts_at', 'label' => 'Mulai', 'type' => 'time', 'required' => true],
                ['name' => 'ends_at', 'label' => 'Selesai', 'type' => 'time', 'required' => true],
                ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea'],
                ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number'],
                ['name' => 'dates_before', 'label' => 'Tanggal Sebelum UTS', 'type' => 'dates'],
                ['name' => 'dates_after', 'label' => 'Tanggal Sesudah UTS', 'type' => 'dates'],
            ],
            'timelines' => [
                ['name' => 'term_id', 'label' => 'Periode Akademik', 'type' => 'terms', 'required' => true],
                ['name' => 'type', 'label' => 'Jenis Agenda', 'type' => 'select', 'options' => ['krs' => 'KRS', 'uts' => 'UTS', 'uas' => 'UAS', 'semester_pendek' => 'Semester Pendek', 'lainnya' => 'Lainnya'], 'required' => true],
                ['name' => 'title', 'label' => 'Nama Agenda', 'type' => 'text', 'required' => true],
                ['name' => 'starts_on', 'label' => 'Mulai', 'type' => 'date', 'required' => true],
                ['name' => 'ends_on', 'label' => 'Selesai', 'type' => 'date', 'required' => true],
                ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea'],
                ['name' => 'source_url', 'label' => 'Sumber Resmi (HTTPS)', 'type' => 'url'],
                ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number'],
                ['name' => 'is_published', 'label' => 'Publikasikan', 'type' => 'checkbox'],
            ],
            'groups' => [
                ['name' => 'class_id', 'label' => 'Kelas (opsional)', 'type' => 'classes'],
                ['name' => 'cohort_year', 'label' => 'Angkatan', 'type' => 'number'],
                ['name' => 'title', 'label' => 'Nama Grup', 'type' => 'text', 'required' => true],
                ['name' => 'url', 'label' => 'Tautan WhatsApp/Telegram', 'type' => 'url', 'required' => true],
                ['name' => 'is_published', 'label' => 'Publikasikan', 'type' => 'checkbox'],
            ],
            'faqs' => [
                ['name' => 'placement', 'label' => 'Penempatan', 'type' => 'select', 'options' => ['home' => 'Beranda', 'akademis' => 'Akademis', 'prodi' => 'Program Studi', 'maba' => 'Mahasiswa Baru'], 'required' => true],
                ['name' => 'question', 'label' => 'Pertanyaan', 'type' => 'text', 'required' => true],
                ['name' => 'answer', 'label' => 'Jawaban', 'type' => 'textarea', 'required' => true],
                ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number'],
                ['name' => 'is_published', 'label' => 'Publikasikan', 'type' => 'checkbox'],
            ],
        };
    }

    public function save(Request $request, string $kind, ?int $id = null)
    {
        abort_unless(isset($this->tables[$kind]), 404);
        [$table] = $this->tables[$kind];

        if ($id !== null) {
            abort_unless(DB::table($table)->where('id', $id)->exists(), 404);
        }

        $rules = match ($kind) {
            'terms' => [
                'academic_year' => 'required|string|max:20',
                'term' => 'required|in:ganjil,genap,pendek',
                'published_at' => 'nullable|date',
            ],
            'classes' => [
                'term_id' => 'required|exists:academic_terms,id',
                'semester' => 'required|integer|between:1,14',
                'code' => 'required|string|max:30',
                'cohort_year' => 'nullable|integer|between:2000,2100',
            ],
            'schedules' => [
                'class_id' => 'required|exists:academic_classes,id',
                'type' => 'required|in:kuliah,praktikum',
                'course_name' => 'required|string|max:255',
                'course_code' => 'nullable|string|max:40',
                'lecturer' => 'nullable|string|max:255',
                'room' => 'nullable|string|max:100',
                'sks' => 'required|integer|between:0,20',
                'weekday' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
                'starts_at' => 'required|date_format:H:i',
                'ends_at' => 'required|date_format:H:i|after:starts_at',
                'note' => 'nullable|string|max:1000',
                'sort_order' => 'nullable|integer|between:0,999999',
                'dates_before' => 'nullable|string',
                'dates_after' => 'nullable|string',
            ],
            'timelines' => [
                'term_id' => 'required|exists:academic_terms,id',
                'type' => 'required|in:krs,uts,uas,semester_pendek,lainnya',
                'title' => 'required|string|max:255',
                'starts_on' => 'required|date',
                'ends_on' => 'required|date|after_or_equal:starts_on',
                'description' => 'nullable|string|max:5000',
                'source_url' => 'nullable|url:https|max:2048',
                'is_published' => 'boolean',
                'sort_order' => 'nullable|integer|between:0,999999',
            ],
            'groups' => [
                'class_id' => 'nullable|exists:academic_classes,id',
                'cohort_year' => 'nullable|integer|between:2000,2100',
                'title' => 'required|string|max:255',
                'url' => 'required|url|max:2048',
                'is_published' => 'boolean',
            ],
            'faqs' => [
                'placement' => 'required|in:home,akademis,prodi,maba',
                'question' => 'required|string|max:255',
                'answer' => 'required|string|max:5000',
                'sort_order' => 'nullable|integer|between:0,999999',
                'is_published' => 'boolean',
            ],
        };

        if ($kind === 'terms') {
            $rules['academic_year'] = ['required', 'string', 'max:20',
                Rule::unique('academic_terms', 'academic_year')
                    ->where('term', $request->input('term'))->ignore($id)];
        } elseif ($kind === 'classes') {
            $rules['code'] = ['required', 'string', 'max:30',
                Rule::unique('academic_classes', 'code')
                    ->where('term_id', $request->input('term_id'))
                    ->where('semester', $request->input('semester'))->ignore($id)];
        }

        $data = $request->validate($rules);
        // Explicit nulls bypass database defaults; normalize optional form fields before writing.
        if ($kind === 'schedules') {
            $data['lecturer'] = $data['lecturer'] ?? '';
            $data['room'] = $data['room'] ?? '';
        }
        if (in_array($kind, ['schedules', 'timelines', 'faqs'], true)) {
            $data['sort_order'] = $data['sort_order'] ?? 0;
        }
        if (in_array($kind, ['timelines', 'groups', 'faqs'], true)) {
            // The hidden 0 value lets an unchecked inline publish toggle clear an existing true value.
            $data['is_published'] = $request->boolean('is_published');
        }

        $warning = false;
        $dates = [];

        if ($kind === 'terms' && filled($data['published_at'] ?? null)) {
            $data['published_at'] = date('Y-m-d H:i:s', strtotime($data['published_at']));
        }

        if ($kind === 'schedules') {
            foreach (['dates_before' => 'sebelum_uts', 'dates_after' => 'sesudah_uts'] as $field => $phase) {
                $dates[$phase] = preg_split('/[\s,]+/', trim($data[$field] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
                validator(
                    [$phase => $dates[$phase]],
                    [$phase => 'array|max:150', $phase.'.*' => 'date_format:Y-m-d']
                )->validate();
                unset($data[$field]);
            }

            $class = DB::table('academic_classes')->find($data['class_id']);
            $overlap = fn ($query) => $query
                ->where('weekday', $data['weekday'])
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
                ->when($id, fn ($builder) => $builder->where('academic_schedules.id', '!=', $id));

            $classConflict = $overlap(DB::table('academic_schedules')->where('class_id', $class->id))->exists();
            $lecturerConflict = filled($data['lecturer'] ?? null)
                && $overlap(DB::table('academic_schedules')
                    ->join('academic_classes', 'academic_classes.id', '=', 'academic_schedules.class_id')
                    ->where('academic_classes.term_id', $class->term_id)
                    ->where('academic_schedules.lecturer', $data['lecturer']))
                    ->exists();
            $warning = $classConflict || $lecturerConflict;
        }

        try {
            DB::transaction(function () use ($table, $kind, $data, $dates, &$id) {
                $data['updated_at'] = now();
                if ($id === null) {
                    $id = DB::table($table)->insertGetId($data + ['created_at' => now()]);
                } else {
                    DB::table($table)->where('id', $id)->update($data);
                }

                if ($kind === 'schedules') {
                    DB::table('academic_schedule_dates')->where('schedule_id', $id)->delete();
                    foreach ($dates as $phase => $meetingDates) {
                        foreach (array_unique($meetingDates) as $meetingDate) {
                            DB::table('academic_schedule_dates')->insert([
                                'schedule_id' => $id,
                                'phase' => $phase,
                                'meeting_date' => $meetingDate,
                            ]);
                        }
                    }
                }
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Validation can race with another writer; the unique index remains authoritative.
            $field = match ($kind) {
                'terms' => 'academic_year',
                'classes' => 'code',
                default => null,
            };
            if ($field === null) {
                throw $exception;
            }
            throw ValidationException::withMessages([
                $field => 'Kombinasi data akademik tersebut sudah digunakan.',
            ]);
        }

        return redirect()->route('admin.academic.index', ['kind' => $kind])
            ->with('success', 'Data akademik tersimpan.')
            ->with('warning', $warning
                ? 'Jadwal tumpang tindih dengan kelas atau waktu dosen lain. Periksa kembali sebelum menerbitkan.'
                : null);
    }

    public function delete(string $kind, int $id)
    {
        abort_unless(isset($this->tables[$kind]), 404);
        DB::table($this->tables[$kind][0])->where('id', $id)->delete();

        return back()->with('success', 'Data dihapus.');
    }
}
