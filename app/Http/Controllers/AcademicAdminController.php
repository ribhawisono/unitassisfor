<?php

namespace App\Http\Controllers;

use App\Services\AcademicPeriods;
use App\Services\AcademicSchedules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicAdminController extends Controller
{
    private array $tables = [
        'timelines' => ['academic_timelines', 'Kalender Akademik'],
        'faqs' => ['faqs', 'FAQ'],
    ];

    public function index(Request $request, string $kind)
    {
        abort_unless(isset($this->tables[$kind]), 404);

        [$table, $title] = $this->tables[$kind];
        $fields = $this->fieldsFor($kind);
        $rows = DB::table($table)->orderByDesc('id')->paginate(20)->withQueryString();

        $edit = null;
        if ($request->integer('edit') > 0) {
            $edit = DB::table($table)->find($request->integer('edit'));
            abort_if($edit === null, 404);
        }

        $terms = DB::table('academic_terms')->orderByDesc('id')->get();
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
            'edit',
            'createMode',
            'fields',
            'initialForm',
            'storeUrl',
            'updateUrl'
        ));
    }

    public function schedules(Request $request)
    {
        $term = AcademicPeriods::current();
        $parity = $term->term ?? 'ganjil';
        $classMap = AcademicPeriods::classMap($parity, $term->cohort_classes ?? null);

        $nextYear = $parity === 'genap' ? AcademicPeriods::nextAcademicYear($term->academic_year) : null;
        $archive = $request->query('panel') === 'archive' ? $this->scheduleArchive($request) : [];

        return view('admin.academic.schedule-tools', compact('term', 'parity', 'classMap', 'nextYear') + $archive);
    }

    public function redirectLegacy(Request $request)
    {
        return redirect()->route('admin.academic.schedules', $request->only([
            'panel', 'period', 'archive_semester', 'archive_class', 'page', 'semester',
        ]));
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
            'faqs' => [
                'placement' => 'required|in:home,akademis,prodi,maba',
                'question' => 'required|string|max:255',
                'answer' => 'required|string|max:5000',
                'sort_order' => 'nullable|integer|between:0,999999',
                'is_published' => 'boolean',
            ],
        };

        $data = $request->validate($rules);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_published'] = $request->boolean('is_published');
        $data['updated_at'] = now();

        if ($id === null) {
            DB::table($table)->insert($data + ['created_at' => now()]);
        } else {
            DB::table($table)->where('id', $id)->update($data);
        }

        return redirect()->route('admin.academic.index', ['kind' => $kind])
            ->with('success', 'Data akademik tersimpan.');
    }

    public function delete(string $kind, int $id)
    {
        abort_unless(isset($this->tables[$kind]), 404);
        DB::table($this->tables[$kind][0])->where('id', $id)->delete();

        return back()->with('success', 'Data dihapus.');
    }
}
