<?php

namespace App\Http\Controllers;

use App\Services\AcademicPeriods;
use App\Services\AcademicSchedules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

        if ($kind === 'schedules') {
            $term = AcademicPeriods::current();
            $parity = $term->term ?? 'ganjil';
            $classMap = AcademicPeriods::classMap($parity, $term->cohort_classes ?? null);

            $nextYear = $parity === 'genap' ? AcademicPeriods::nextAcademicYear($term->academic_year) : null;
            $archive = $request->query('panel') === 'archive' ? $this->scheduleArchive($request) : [];

            return view('admin.academic.schedule-tools', compact('term', 'parity', 'classMap', 'nextYear') + $archive);
        }

        [$table, $title] = $this->tables[$kind];
        $fields = $this->fieldsFor($kind);
        $rows = DB::table($table)->orderByDesc('id')->paginate(20)->withQueryString();

        $edit = null;
        if ($request->integer('edit') > 0) {
            $edit = DB::table($table)->find($request->integer('edit'));
            abort_if($edit === null, 404);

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

    private function scheduleArchive(Request $request): array
    {
        $periods = DB::table('academic_terms')->whereNotNull('schedule_archived_at')
            ->orderByDesc('schedule_archived_at')->orderByDesc('id')->get();
        $periodId = $request->integer('period');
        $archivedPeriod = $periodId ? $periods->firstWhere('id', $periodId) : $periods->first();
        abort_if($periodId && ! $archivedPeriod, 404);
        if (! $archivedPeriod) {
            return compact('periods', 'archivedPeriod');
        }

        $classes = DB::table('academic_classes')->where('term_id', $archivedPeriod->id)
            ->orderBy('semester')->orderBy('code')->get(['id', 'semester', 'code']);
        $semesters = $classes->pluck('semester')->unique();
        $semester = $request->integer('archive_semester');
        $classId = $request->integer('archive_class');
        $archivedRows = DB::table('academic_schedules')
            ->join('academic_classes as classes', 'classes.id', '=', 'academic_schedules.class_id')
            ->where('classes.term_id', $archivedPeriod->id)
            ->when($semester, fn ($query) => $query->where('classes.semester', $semester))
            ->when($classId, fn ($query) => $query->where('classes.id', $classId))
            ->orderBy('classes.semester')->orderBy('classes.code')
            ->orderByRaw('case academic_schedules.weekday '
                .implode(' ', array_map(fn ($day) => 'when ? then '.$day, array_keys(AcademicSchedules::DAYS)))
                .' else 7 end', AcademicSchedules::DAYS)
            ->orderBy('academic_schedules.starts_at')->orderBy('academic_schedules.id')
            ->paginate(25, ['academic_schedules.*', 'classes.semester', 'classes.code as class_code'])
            ->withQueryString()
            ->appends('period', $archivedPeriod->id);

        return compact('periods', 'archivedPeriod', 'semesters', 'semester', 'classes', 'classId', 'archivedRows');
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

        if ($kind === 'schedules') {
            return $this->saveSchedule($request, $id);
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
        if (in_array($kind, ['timelines', 'faqs'], true)) {
            $data['sort_order'] = $data['sort_order'] ?? 0;
        }
        if (in_array($kind, ['timelines', 'groups', 'faqs'], true)) {
            // The hidden 0 value lets an unchecked inline publish toggle clear an existing true value.
            $data['is_published'] = $request->boolean('is_published');
        }

        if ($kind === 'terms' && filled($data['published_at'] ?? null)) {
            $data['published_at'] = date('Y-m-d H:i:s', strtotime($data['published_at']));
        }

        try {
            DB::transaction(function () use ($table, $data, $id) {
                $data['updated_at'] = now();
                if ($id === null) {
                    DB::table($table)->insert($data + ['created_at' => now()]);
                } else {
                    DB::table($table)->where('id', $id)->update($data);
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
            ->with('success', 'Data akademik tersimpan.');
    }

    private function saveSchedule(Request $request, ?int $id)
    {
        $input = $request->validate(['class_id' => 'required|integer|exists:academic_classes,id'], AcademicSchedules::messages(), ['class_id' => 'kelas']);
        [$data, $dates] = AcademicSchedules::validate($request->all());
        $class = DB::table('academic_classes')->find($input['class_id']);
        abort_if($class === null, 404);

        $conflicts = AcademicSchedules::forTerm($class->term_id, function () use ($class, $data, $dates, $id) {
            $current = DB::table('academic_classes')->where('term_id', $class->term_id)->lockForUpdate()->find($class->id);
            abort_if($current === null, 404);
            if ($id !== null) {
                abort_unless(DB::table('academic_schedules')->where('id', $id)->lockForUpdate()->first(), 404);
            }
            $conflicts = AcademicSchedules::conflicts($current->term_id, $current->id, $data, $id);
            AcademicSchedules::save($current->id, $data, $dates, $id);

            return $conflicts;
        });

        return redirect()->route('admin.academic.index', ['kind' => 'schedules'])
            ->with('success', 'Data akademik tersimpan.')
            ->with('warning', in_array(true, $conflicts, true)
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
