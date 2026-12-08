<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Support\ArticleHtml;
use App\Support\ArticleMedia;
use App\Support\AdminMedia;
use Illuminate\Validation\Rule;
use App\Support\PublicSlug;
use App\Support\ManagementPhoto;
use App\Models\AdminActivityLog;
use App\Models\ArticleSubmission;
use App\Models\Article;
use App\Models\Aspirasi;
use App\Models\Member;
use App\Models\Division;
use App\Models\Period;
use App\Models\Information;
use Illuminate\Support\Str;
use App\Models\Event;
use App\Models\AcademicModule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminController extends Controller
{
    // Dashboard Overview
    public function index(Request $request, \App\Services\TrafficReport $reports)
    {
        $pendingCount = ArticleSubmission::where('status', 'pending')->count();
        $approvedCount = ArticleSubmission::where('status', 'approved')->count();
        $membersCount = Member::count();

        // Read the same primary table as the inbox so the total reflects new submissions.
        $aspirasiCount = Aspirasi::query()->useWritePdo()->count();

        $traffic = $reports->forRange($request->query('range'));
        $activePeriod = Period::where('is_active', true)->first();
        $root = Storage::disk('public')->path('');
        $mediaReady = is_dir($root) && is_readable($root) && is_writable($root);
        $gdAvailable = extension_loaded('gd');
        $unpublished = collect([Article::class, Event::class, Information::class])->sum(
            fn ($model) => $model::whereIn('status', [Article::STATUS_DRAFT, Article::STATUS_SCHEDULED])
                ->whereNotIn('id', $model::published()->select('id'))->count()
        );
        $activeTerm = app(\App\Services\AcademicResolver::class)->activeTerm();
        $activeMembers = $activePeriod ? $activePeriod->members()->count() : 0;
        $recentActivity = \App\Models\AdminActivityLog::latest()->orderByDesc('id')->limit(6)->get();
        return response()->view('admin.dashboard', compact('recentActivity', 'pendingCount', 'approvedCount', 'membersCount', 'aspirasiCount', 'traffic', 'activePeriod', 'activeTerm', 'activeMembers', 'mediaReady', 'gdAvailable', 'unpublished'))
            ->header('Cache-Control', 'private, no-store');
    }

    // -------------------------------------------------------------
    // MODUL 1: KURASI ARTIKEL MAHASISWA
    // -------------------------------------------------------------
    public function submissions(Request $request)
    {
        $status = $request->query('status');
        $submissions = ArticleSubmission::query()
            ->when(in_array($status, ['pending', 'approved'], true), fn ($query) => $query->where('status', $status))
            ->latest()->get();
        return view('admin.submissions.index', compact('submissions'));
    }

    public function showSubmission($id)
    {
        $submission = ArticleSubmission::findOrFail($id);
        return view('admin.submissions.show', compact('submission'));
    }

    public function submissionPhoto(ArticleSubmission $submission, string $field)
    {
        abort_unless(in_array($field, ArticleMedia::FIELDS, true) && $submission->status !== 'rejected', 404);
        $path = $submission->$field;
        abort_unless($path, 404);
        $disk = Storage::disk(str_starts_with($path, 'pending/') ? 'local' : 'public');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store'], 'inline');
    }

    public function approveSubmission($id)
    {
        $published = [];
        try {
            DB::transaction(function () use ($id, &$published) {
                $submission = $this->transitionSubmission($id, 'approved');
                $content = ArticleHtml::validated($submission->content);
                foreach (ArticleMedia::FIELDS as $field) {
                    $path = $submission->$field;
                    // Existing submissions already reference public files. New drafts use pending/.
                    if (! $path || ! str_starts_with($path, 'pending/')) {
                        continue;
                    }
                    $copy = $published[$path] ??= 'submissions/'.Str::uuid().'.'.pathinfo($path, PATHINFO_EXTENSION);
                    $bytes = Storage::disk('local')->get($path);
                    if ($bytes === null || ! Storage::disk('public')->put($copy, $bytes)) {
                        throw ValidationException::withMessages([$field => 'Foto belum dapat diterbitkan. Coba kembali.']);
                    }
                    $submission->$field = $copy;
                }
                if (! $submission->save()) {
                    throw new RuntimeException('Penyimpanan foto artikel dibatalkan.');
                }
                $article = new Article($submission->only(['title', 'author_name', 'author_npm', ...ArticleMedia::FIELDS]));
                $article->article_submission_id = $submission->id;
                $article->content = $content;
                $article->excerpt = $submission->excerpt ?? Str::limit(strip_tags($content), 120);
                PublicSlug::unique($article->title, Article::query(), 'blog', 'artikel', $article);
            }, 5);
        } catch (Throwable $error) {
            foreach ($published as $path) {
                ArticleMedia::remove('public', $path);
            }
            throw $error;
        }
        foreach (array_keys($published) as $path) {
            ArticleMedia::remove('local', $path);
        }

        return redirect()->route('admin.submissions')->with('success', 'Artikel berhasil disetujui dan terbit di Blog!');
    }

    public function rejectSubmission($id)
    {
        $submission = DB::transaction(fn () => $this->transitionSubmission($id, 'rejected'));
        foreach (array_filter($submission->only(ArticleMedia::FIELDS)) as $path) {
            if (str_starts_with($path, 'pending/')) {
                ArticleMedia::remove('local', $path);
            } elseif (str_starts_with($path, 'submissions/') && ! ArticleMedia::publicPhotoInUse($path)) {
                ArticleMedia::remove('public', $path);
            }
        }

        return redirect()->back()->with('success', 'Artikel ditolak.');
    }

    private function transitionSubmission($id, string $status): ArticleSubmission
    {
        $updated = ArticleSubmission::whereKey($id)->where('status', 'pending')->update(['status' => $status]);
        $submission = ArticleSubmission::findOrFail($id);
        abort_unless($updated === 1, 409, 'Kiriman sudah diproses.');

        \App\Models\AdminActivityLog::record($status === 'approved' ? 'approved' : 'updated', 'Kiriman Artikel',
            $submission->title, ArticleSubmission::class, $submission->id, ['status' => ['old' => 'pending', 'new' => $status]]);

        return $submission;
    }

    // -------------------------------------------------------------
    // MODUL 2: BLOG & ARTIKEL ADMIN (FULL CRUD & FIX SLUG)
    // -------------------------------------------------------------
    public function articles(Request $request)
    {
        $articles = $this->filterPublication(Article::query(), $request)->latest()->orderByDesc('id')->paginate(25)->withQueryString();
        return view('admin.articles.index', compact('articles'));
    }

    private function filterPublication(Builder $query, Request $request): Builder
    {
        return match ($request->query('status')) {
            'published' => $query->published(),
            'archived', 'draft' => $query->where('status', $request->query('status')),
            default => $query,
        };
    }

    public function changePublication(string $kind, int $id, string $action)
    {
        $archive = $action === 'archive';
        DB::transaction(function () use ($kind, $id, $archive) {
            $query = $kind === 'articles' ? Article::query() : Event::query();
            $record = $query->lockForUpdate()->findOrFail($id);
            $previous = $record->status;
            abort_unless($archive ? $record->isEffectivelyPublished() : $previous === 'archived', 409, 'Status publikasi sudah berubah.');

            $record->status = $archive ? 'archived' : 'published';
            if (! $archive && $record->published_at === null) {
                $record->published_at = $record->created_at;
            }
            $record->saveQuietly();
            AdminActivityLog::record($archive ? 'archived' : 'republished', $kind === 'articles' ? 'Artikel' : 'Event',
                $record->title, $record::class, $record->id, ['status' => ['old' => $previous, 'new' => $record->status]]);
        });

        return back()->with('success', $archive ? 'Konten berhasil diarsipkan.' : 'Konten berhasil diterbitkan kembali.');
    }

    public function createArticle()
    {
        return view('admin.articles.create');
    }

    public function storeArticle(Request $request)
    {
        $data = $request->validate([
            'title'         => 'required|string|max:255',
            'content'       => 'required|string|max:50000',
            'excerpt'       => 'nullable|string|max:500',
            'author_name'   => 'required|string|max:255',
            'photo_primary' => 'required|'.\App\Support\ContentImage::RULE,
            'photo_secondary' => Event::IMAGE_RULE,
            'photo_extra' => Event::IMAGE_RULE,
        ], \App\Support\ContentImage::messages(['photo_primary', 'photo_secondary', 'photo_extra']));

        $data += $this->publicationData($request);
        $data['content'] = ArticleHtml::validated($data['content']);
        $data['excerpt'] = $data['excerpt'] ?? Str::limit(strip_tags($data['content']), 120);
        $data['author_npm'] = 'ADMIN-UNITAS';
        \App\Support\ContentImage::withOptimized($request, ArticleMedia::FIELDS, fn ($optimizedRequest, $uploads) => AdminMedia::save(new Article, array_replace($data, $uploads), $optimizedRequest, ArticleMedia::FIELDS, 'articles'));

        return redirect()->route('admin.articles')->with('success', 'Artikel berhasil disimpan.')
            ->with('saved_content_draft', $this->savedContentDraft($request, route('admin.articles.create', [], absolute: false)));
    }

    public function editArticle($id)
    {
        $article = Article::findOrFail($id);
        return view('admin.articles.edit', compact('article'));
    }

    public function updateArticle(Request $request, $id)
    {
        $article = Article::findOrFail($id);

        $data = $request->validate([
            'title'         => 'required|string|max:255',
            'content'       => 'required|string|max:50000',
            'excerpt'       => 'nullable|string|max:500',
            'author_name'   => 'required|string|max:255',
            'photo_primary' => 'nullable|'.\App\Support\ContentImage::RULE,
            'photo_secondary' => Event::IMAGE_RULE,
            'photo_extra' => Event::IMAGE_RULE,
        ], \App\Support\ContentImage::messages(['photo_primary', 'photo_secondary', 'photo_extra']));

        $data += $this->publicationData($request, $article);
        $data['content'] = ArticleHtml::validated($data['content']);
        $data['excerpt'] = $data['excerpt'] ?? Str::limit(strip_tags($data['content']), 120);
        \App\Support\ContentImage::withOptimized($request, ArticleMedia::FIELDS, fn ($optimizedRequest, $uploads) => AdminMedia::save($article, array_replace($data, $uploads), $optimizedRequest, ArticleMedia::FIELDS, 'articles'));

        return redirect()->route('admin.articles')->with('success', 'Artikel berhasil diperbarui!')
            ->with('saved_content_draft', $this->savedContentDraft($request, route('admin.articles.edit', $id, absolute: false)));
    }

    public function destroyArticle($id)
    {
        AdminMedia::destroy(Article::findOrFail($id), ArticleMedia::FIELDS);
        return redirect()->back()->with('success', 'Artikel berhasil dihapus.');
    }

    // -------------------------------------------------------------
    // MODUL 3: MANAJEMEN STRUKTURAL (FULL CRUD)
    // -------------------------------------------------------------
    public function members(Request $request)
    {
        $periods = Period::all();
        $divisions = Division::with('periods:id')->get();

        $selectedPeriodId = $request->query('period_id', $periods->firstWhere('is_active', true)?->id ?? $periods->first()?->id);
        $selectedPeriod = $periods->firstWhere('id', $selectedPeriodId);
        abort_if($request->filled('period_id') && ! $selectedPeriod, 404);

        $archiveUnlocked = $selectedPeriod && ! $selectedPeriod->is_active
            && $request->query('unlock_archive') === '1';
        $canManageMembers = $selectedPeriod && ($selectedPeriod->is_active || $archiveUnlocked);
        $formPeriods = $periods->filter(fn (Period $period) => $period->is_active || ($archiveUnlocked && $selectedPeriod->is($period)));
        $members = Member::with(['period', 'division'])->where('period_id', $selectedPeriod?->id)->get();

        return view('admin.members.index', compact('members', 'periods', 'divisions', 'selectedPeriodId',
            'selectedPeriod', 'archiveUnlocked', 'canManageMembers', 'formPeriods'));
    }

    private function authorizeMemberPeriods(Request $request, int ...$periodIds): void
    {
        $periodIds = array_unique($periodIds);
        $periods = Period::query()->whereKey($periodIds)->orderBy('id')->lockForUpdate()->get();
        abort_unless($periods->count() === count($periodIds), 404);
        abort_if(! $this->archiveOverride($request)
            && $periods->contains(fn (Period $period) => ! $period->is_active),
            403, 'Periode arsip terkunci. Buka kunci arsip sebelum mengubah data pengurus.');
    }

    private function archiveOverride(Request $request): bool
    {
        return in_array($request->input('unlock_archive'), ['1', 1], true);
    }

    public function storeMember(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'role'            => 'required|string|max:255',
            'period_id'       => 'required|integer|exists:periods,id',
            'division_id'     => ['required', 'integer', Rule::exists('division_period', 'division_id')->where('period_id', $request->integer('period_id'))],
            'tupoksi'         => 'nullable|string|max:5000',
            'photo_primary'   => ['required', ...ManagementPhoto::rules()],
            'photo_secondary' => ['nullable', ...ManagementPhoto::rules()],
        ]);

        $data['tupoksi'] = array_values(array_filter(array_map('trim', explode(',', $data['tupoksi'] ?? ''))));
        AdminMedia::save(new Member, $data, $request, ['photo_primary', 'photo_secondary'], 'members',
            fn () => $this->authorizeMemberPeriods($request, $data['period_id']));

        return redirect()->back()->with('success', 'Pengurus berhasil ditambahkan!');
    }

    public function editMember(Request $request, $id)
    {
        $member = Member::with('period')->findOrFail($id);
        $archiveUnlocked = ! $member->period->is_active && $request->query('unlock_archive') === '1';
        $returnUrl = route('admin.members', ['period_id' => $member->period_id]);
        if (! $member->period->is_active && ! $archiveUnlocked) {
            return redirect($returnUrl);
        }

        if ($archiveUnlocked) {
            $returnUrl = route('admin.members', ['period_id' => $member->period_id, 'unlock_archive' => 1]);
        }
        $periods = Period::where('is_active', true)
            ->when($archiveUnlocked, fn ($query) => $query->orWhere('id', $member->period_id))->get();
        $divisions = Division::with('periods:id')->get();

        return view('admin.members.edit', compact('member', 'periods', 'divisions', 'archiveUnlocked', 'returnUrl'));
    }

    public function updateMember(Request $request, $id)
    {
        $member = Member::findOrFail($id);

        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'role'            => 'required|string|max:255',
            'period_id'       => 'required|integer|exists:periods,id',
            'division_id'     => ['required', 'integer', Rule::exists('division_period', 'division_id')->where('period_id', $request->integer('period_id'))],
            'tupoksi'         => 'nullable|string|max:5000',
            'photo_primary'   => ['nullable', ...ManagementPhoto::rules()],
            'photo_secondary' => ['nullable', ...ManagementPhoto::rules()],
        ]);

        $data['tupoksi'] = array_values(array_filter(array_map('trim', explode(',', $data['tupoksi'] ?? ''))));
        AdminMedia::save($member, $data, $request, ['photo_primary', 'photo_secondary'], 'members',
            fn (Member $current) => $this->authorizeMemberPeriods($request, $current->period_id, $data['period_id']));

        $filters = ['period_id' => $data['period_id']];
        if ($this->archiveOverride($request)) {
            $filters['unlock_archive'] = 1;
        }

        return redirect()->route('admin.members', $filters)->with('success', 'Data pengurus berhasil diubah!');
    }

    public function destroyMember(Request $request, $id)
    {
        AdminMedia::destroy(Member::findOrFail($id), ['photo_primary', 'photo_secondary'],
            fn (Member $current) => $this->authorizeMemberPeriods($request, $current->period_id));
        return redirect()->back()->with('success', 'Pengurus berhasil dihapus.');
    }

    // -------------------------------------------------------------
    // MODUL 4: MANAJEMEN EVENT & KEGIATAN (FULL CRUD)
    // -------------------------------------------------------------
    public function events(Request $request)
    {
        $events = $this->filterPublication(Event::query(), $request)->orderByDesc('id')->get();

        return view('admin.events.index', compact('events'));
    }

    public function storeEvent(Request $request)
    {
        $event = new Event;
        $data = $this->validateEvent($request, $event);
        \App\Support\ContentImage::withOptimized($request, ['cover_image'], fn ($optimizedRequest, $uploads) => AdminMedia::save($event, array_replace($data, $uploads), $optimizedRequest, ['cover_image'], 'events'));

        return redirect()->back()->with('success', 'Event baru berhasil ditambahkan!')
            ->with('saved_content_draft', $this->savedContentDraft($request, route('admin.events', [], absolute: false)));
    }

    public function editEvent($id)
    {
        $event = Event::findOrFail($id);

        return view('admin.events.edit', compact('event'));
    }

    public function updateEvent(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $data = $this->validateEvent($request, $event);
        \App\Support\ContentImage::withOptimized($request, ['cover_image'], fn ($optimizedRequest, $uploads) => AdminMedia::save($event, array_replace($data, $uploads), $optimizedRequest, ['cover_image'], 'events'));

        return redirect()->route('admin.events')->with('success', 'Data event berhasil diperbarui!')
            ->with('saved_content_draft', $this->savedContentDraft($request, route('admin.events.edit', $id, absolute: false)));
    }

    public function destroyEvent($id)
    {
        Event::findOrFail($id)->delete();

        return redirect()->back()->with('success', 'Event berhasil dihapus!');
    }

    private function savedContentDraft(Request $request, string $path): ?array
    {
        $revision = $request->input('_draft_revision');

        return is_string($revision) && preg_match('/^\d{1,10}(?:-\d{1,10}){3}$/D', $revision)
            ? ['path' => $request->getBaseUrl().$path, 'revision' => $revision]
            : null;
    }

    private function publicationData(Request $request, Article|Event|Information|null $record = null): array
    {
        if ($record?->status === 'archived') {
            return [];
        }

        $data = $request->validate([
            'status' => 'sometimes|required|in:published,draft,scheduled',
        ], [
            'status.required' => 'Pilih status publikasi.',
            'status.in' => 'Status publikasi tidak valid.',
        ]);
        $status = $data['status'] ?? $record?->status ?? Article::STATUS_PUBLISHED;

        $publishedAt = $request->input('published_at');
        if (! $request->has('published_at') && $status === $record?->status
            && ($status === Article::STATUS_PUBLISHED || ! $request->has('status'))) {
            $publishedAt = $record->published_at;
        }

        $publication = validator([
            'status' => $status,
            'published_at' => $publishedAt,
        ], [
            'published_at' => 'exclude_if:status,draft|nullable|required_if:status,scheduled|date',
        ], [
            'published_at.required_if' => 'Tanggal dan waktu tayang wajib diisi untuk konten terjadwal.',
            'published_at.date' => 'Tanggal dan waktu tayang tidak valid.',
        ])->validate();

        $publishedAt = $publication['published_at'] ?? null;
        if (is_string($publishedAt)) {
            $publishedAt = Carbon::parse($publishedAt, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        }

        return [
            'status' => $status,
            'published_at' => $publishedAt ?? ($status === Article::STATUS_PUBLISHED ? now() : null),
        ];
    }

    private function validateEvent(Request $request, Event $event): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'date' => 'required|date_format:Y-m-d',
            'date_label' => 'required|string|max:255',
            'excerpt' => 'required|string|max:1000',
            'description' => 'required|string|max:15000',
            'drive_folder_id' => ['nullable', 'string', 'max:2048', function ($attribute, $value, $fail) {
                if (! (new Event(['drive_folder_id' => $value]))->documentationUrl()) {
                    $fail('Masukkan ID folder atau tautan folder Google Drive yang valid.');
                }
            }],
            'cover_image' => Event::IMAGE_RULE,
        ], \App\Support\ContentImage::messages(['cover_image']));
        $data += $this->publicationData($request, $event);
        $data['description'] = ArticleHtml::sanitize($data['description']);
        validator($data, ['description' => 'required|string|max:15000'])->validate();
        return $data;
    }

    // -------------------------------------------------------------
    // MODUL 5: MANAJEMEN INFORMASI (FULL CRUD)
    // -------------------------------------------------------------
    public function informasi()
    {
        $informasi = Information::latest()->get();
        return view('admin.informasi.index', compact('informasi'));
    }

    public function storeInformasi(Request $request)
    {
        $data = $request->validate([
            'title'      => 'required|string|max:255',
            'category'   => 'required|string|max:255',
            'excerpt'    => 'required|string|max:255',
            'content'    => 'nullable|string|max:16000',
            'image_path' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data['content'] = isset($data['content']) ? ArticleHtml::sanitize($data['content']) : null;
        // Link attributes added by sanitization count toward the database-safe text limit too.
        validator($data, ['content' => 'nullable|string|max:16000'])->validate();
        $data += $this->publicationData($request);
        $data['is_active'] = $request->boolean('is_active');
        AdminMedia::save(new Information, $data, $request, ['image_path'], 'informasi');

        return redirect()->back()->with('success', 'Informasi baru berhasil ditambahkan!')
            ->with('saved_content_draft', $this->savedContentDraft($request, route('admin.informasi', [], absolute: false)));
    }

    public function editInformasi($id)
    {
        $info = Information::findOrFail($id);
        return view('admin.informasi.edit', compact('info'));
    }

    public function updateInformasi(Request $request, $id)
    {
        $info = Information::findOrFail($id);

        $data = $request->validate([
            'title'      => 'required|string|max:255',
            'category'   => 'required|string|max:255',
            'excerpt'    => 'required|string|max:255',
            'content'    => 'nullable|string|max:16000',
            'image_path' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data['content'] = isset($data['content']) ? ArticleHtml::sanitize($data['content']) : null;
        // Link attributes added by sanitization count toward the database-safe text limit too.
        validator($data, ['content' => 'nullable|string|max:16000'])->validate();
        $data += $this->publicationData($request, $info);
        $data['is_active'] = $request->boolean('is_active');
        AdminMedia::save($info, $data, $request, ['image_path'], 'informasi');

        return redirect()->route('admin.informasi')->with('success', 'Data informasi berhasil diperbarui!')
            ->with('saved_content_draft', $this->savedContentDraft($request, route('admin.informasi.edit', $id, absolute: false)));
    }

    public function destroyInformasi($id)
    {
        AdminMedia::destroy(Information::findOrFail($id), ['image_path']);

        return redirect()->back()->with('success', 'Informasi berhasil dihapus!');
    }

    // -------------------------------------------------------------
    // MODUL 6: MANAJEMEN MODUL PERKULIAHAN PER SEMESTER
    // -------------------------------------------------------------
    public function modul()
    {
        $curriculum = AcademicModule::curriculum();
        $uploadLimitKb = AcademicModule::uploadLimitKb();

        return view('admin.modul.index', compact('curriculum', 'uploadLimitKb'));
    }

    public function uploadModul(Request $request, $semester)
    {
        $module = AcademicModule::findOrFail($semester);
        $request->validate([
            'module_file' => 'required|file|mimes:zip|max:'.AcademicModule::uploadLimitKb(),
        ]);

        // Store into a new path so any failure leaves the previous download intact.
        $path = $request->file('module_file')->store('modules', 'public');
        if (! $path) {
            throw ValidationException::withMessages(['module_file' => 'Modul gagal disimpan. Coba lagi.']);
        }

        try {
            $previous = $this->replaceModulePath($module->getKey(), $path);
        } catch (Throwable $error) {
            $this->deletePublicFile($path);
            throw $error;
        }

        if ($previous && ! AcademicModule::where('module_path', $previous)->exists()) {
            $this->deletePublicFile($previous);
        }

        return redirect()->route('admin.modul')->with('success', "Modul Semester {$semester} berhasil diunggah!");
    }

    public function deleteModul($semester)
    {
        $module = AcademicModule::findOrFail($semester);
        $previous = $this->replaceModulePath($module->getKey(), null);
        if ($previous && ! AcademicModule::where('module_path', $previous)->exists()) {
            $this->deletePublicFile($previous);
        }

        return redirect()->back()->with('success', "Modul Semester {$semester} berhasil dihapus.");
    }

    private function replaceModulePath(int $semester, ?string $path): ?string
    {
        return DB::transaction(function () use ($semester, $path) {
            $module = AcademicModule::query()->lockForUpdate()->findOrFail($semester);
            $previous = $module->module_path;
            if (! $module->update(['module_path' => $path])) {
                throw new RuntimeException('Penyimpanan modul dibatalkan.');
            }

            return $previous;
        }, 3);
    }

    private function deletePublicFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        try {
            if (! Storage::disk('public')->delete($path)) {
                report(new RuntimeException("Gagal menghapus file publik: {$path}"));
            }
        } catch (Throwable $error) {
            report($error);
        }
    }
}
