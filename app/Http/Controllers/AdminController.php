<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\ArticleHtml;
use App\Support\PublicSlug;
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
    public function index()
    {
        $pendingCount = ArticleSubmission::where('status', 'pending')->count();
        $approvedCount = ArticleSubmission::where('status', 'approved')->count();
        $membersCount = Member::count();

        // Read the same primary table as the inbox so the total reflects new submissions.
        $aspirasiCount = Aspirasi::query()->useWritePdo()->count();

        return response()->view('admin.dashboard', compact('pendingCount', 'approvedCount', 'membersCount', 'aspirasiCount'))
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

    public function approveSubmission($id)
    {
        DB::transaction(function () use ($id) {
            // Claim the pending record atomically before creating its public article.
            $submission = $this->transitionSubmission($id, 'approved');
            $content = ArticleHtml::sanitize($submission->content);

            Article::create([
                'article_submission_id' => $submission->id,
                'title' => $submission->title,
                'slug' => PublicSlug::unique($submission->title, Article::query(), 'blog', 'artikel'),
                'excerpt' => $submission->excerpt ?? Str::limit(strip_tags($content), 120),
                'content' => $content,
                'author_name' => $submission->author_name,
                'author_npm' => $submission->author_npm,
                'photo_primary' => $submission->photo_primary,
                'photo_secondary' => $submission->photo_secondary,
                'photo_extra' => $submission->photo_extra,
            ]);
        }, 3);

        return redirect()->route('admin.submissions')->with('success', 'Artikel berhasil disetujui dan terbit di Blog!');
    }

    public function rejectSubmission($id)
    {
        $this->transitionSubmission($id, 'rejected');

        return redirect()->back()->with('success', 'Artikel ditolak.');
    }

    private function transitionSubmission($id, string $status): ArticleSubmission
    {
        $updated = ArticleSubmission::whereKey($id)->where('status', 'pending')->update(['status' => $status]);
        $submission = ArticleSubmission::findOrFail($id);
        abort_unless($updated === 1, 409, 'Kiriman sudah diproses.');

        return $submission;
    }

    // -------------------------------------------------------------
    // MODUL 2: BLOG & ARTIKEL ADMIN (FULL CRUD & FIX SLUG)
    // -------------------------------------------------------------
    public function articles()
    {
        $articles = Article::latest()->get();
        return view('admin.articles.index', compact('articles'));
    }

    public function createArticle()
    {
        return view('admin.articles.create');
    }

    public function storeArticle(Request $request)
    {
        $request->validate([
            'title'         => 'required|string|max:255',
            'content'       => 'required|string|max:50000',
            'excerpt'       => 'nullable|string|max:500',
            'author_name'   => 'required|string|max:255',
            'photo_primary' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'photo_secondary' => Event::IMAGE_RULE,
            'photo_extra' => Event::IMAGE_RULE,
        ]);

        $photoPrimary = $request->file('photo_primary')->store('articles', 'public');
        $photoSecondary = $request->hasFile('photo_secondary') ? $request->file('photo_secondary')->store('articles', 'public') : null;
        $photoExtra = $request->hasFile('photo_extra') ? $request->file('photo_extra')->store('articles', 'public') : null;

        Article::create([
            'title'           => $request->title,
            'slug'            => PublicSlug::unique($request->title, Article::query(), 'blog', 'artikel'),
            'excerpt'         => $request->excerpt ?? Str::limit(strip_tags($request->content), 120),
            'content'         => ArticleHtml::sanitize($request->content),
            'author_name'     => $request->author_name,
            'author_npm'      => 'ADMIN-UNITAS',
            'photo_primary'   => $photoPrimary,
            'photo_secondary' => $photoSecondary,
            'photo_extra'     => $photoExtra,
        ]);

        return redirect()->route('admin.articles')->with('success', 'Artikel resmi berhasil diterbitkan!');
    }

    public function editArticle($id)
    {
        $article = Article::findOrFail($id);
        return view('admin.articles.edit', compact('article'));
    }

    public function updateArticle(Request $request, $id)
    {
        $article = Article::findOrFail($id);

        $request->validate([
            'title'         => 'required|string|max:255',
            'content'       => 'required|string|max:50000',
            'excerpt'       => 'nullable|string|max:500',
            'author_name'   => 'required|string|max:255',
            'photo_primary' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('photo_primary')) {
            $article->photo_primary = $request->file('photo_primary')->store('articles', 'public');
        }

        $article->update([
            'title'       => $request->title,
            'excerpt'     => $request->excerpt ?? Str::limit(strip_tags($request->content), 120),
            'content'     => ArticleHtml::sanitize($request->content),
            'author_name' => $request->author_name,
        ]);

        return redirect()->route('admin.articles')->with('success', 'Artikel berhasil diperbarui!');
    }

    public function destroyArticle($id)
    {
        Article::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Artikel berhasil dihapus.');
    }

    // -------------------------------------------------------------
    // MODUL 3: MANAJEMEN STRUKTURAL (FULL CRUD)
    // -------------------------------------------------------------
    public function members(Request $request)
    {
        $periods = Period::all();
        $divisions = Division::all();

        $activePeriod = Period::where('is_active', true)->first();
        $selectedPeriodId = $request->get('period_id', $activePeriod?->id ?? $periods->first()?->id);

        $members = Member::with(['period', 'division'])
            ->when($selectedPeriodId, function ($query) use ($selectedPeriodId) {
                return $query->where('period_id', $selectedPeriodId);
            })
            ->get();

        return view('admin.members.index', compact('members', 'periods', 'divisions', 'selectedPeriodId'));
    }

    public function storeMember(Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'role'            => 'required|string|max:255',
            'period_id'       => 'required|exists:periods,id',
            'division_id'     => 'required|exists:divisions,id',
            'photo_primary'   => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'photo_secondary' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $photoPrimary = $request->file('photo_primary')->store('members', 'public');
        $photoSecondary = $request->hasFile('photo_secondary') 
            ? $request->file('photo_secondary')->store('members', 'public') 
            : null;

        $tupoksiArray = $request->tupoksi 
            ? array_values(array_filter(array_map('trim', explode(',', $request->tupoksi)))) 
            : [];

        Member::create([
            'period_id'       => $request->period_id,
            'division_id'     => $request->division_id,
            'role'            => $request->role,
            'name'            => $request->name,
            'photo_primary'   => $photoPrimary,
            'photo_secondary' => $photoSecondary,
            'tupoksi'         => $tupoksiArray,
        ]);

        return redirect()->back()->with('success', 'Pengurus berhasil ditambahkan!');
    }

    public function editMember($id)
    {
        $member = Member::findOrFail($id);
        $periods = Period::all();
        $divisions = Division::all();

        return view('admin.members.edit', compact('member', 'periods', 'divisions'));
    }

    public function updateMember(Request $request, $id)
    {
        $member = Member::findOrFail($id);

        $request->validate([
            'name'            => 'required|string|max:255',
            'role'            => 'required|string|max:255',
            'period_id'       => 'required|exists:periods,id',
            'division_id'     => 'required|exists:divisions,id',
            'photo_primary'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'photo_secondary' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('photo_primary')) {
            $member->photo_primary = $request->file('photo_primary')->store('members', 'public');
        }

        if ($request->hasFile('photo_secondary')) {
            $member->photo_secondary = $request->file('photo_secondary')->store('members', 'public');
        }

        $tupoksiArray = $request->tupoksi 
            ? array_values(array_filter(array_map('trim', explode(',', $request->tupoksi)))) 
            : [];

        $member->update([
            'period_id'   => $request->period_id,
            'division_id' => $request->division_id,
            'role'        => $request->role,
            'name'        => $request->name,
            'tupoksi'     => $tupoksiArray,
        ]);

        return redirect()->route('admin.members', ['period_id' => $request->period_id])->with('success', 'Data pengurus berhasil diubah!');
    }

    public function destroyMember($id)
    {
        Member::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Pengurus berhasil dihapus.');
    }

    // -------------------------------------------------------------
    // MODUL 4: MANAJEMEN EVENT & KEGIATAN (FULL CRUD)
    // -------------------------------------------------------------
    public function events()
    {
        $events = Event::query()->orderByDesc('id')->get()->toArray();

        return view('admin.events.index', compact('events'));
    }

    public function storeEvent(Request $request)
    {
        $event = new Event;
        $data = $this->validateEvent($request);
        $data['slug'] = PublicSlug::unique($data['title'], Event::withTrashed(), 'events', 'event');
        $this->saveEvent($event, $request, $data);

        return redirect()->back()->with('success', 'Event baru berhasil ditambahkan!');
    }

    public function editEvent($id)
    {
        $event = Event::findOrFail($id)->toArray();

        return view('admin.events.edit', compact('event'));
    }

    public function updateEvent(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $this->saveEvent($event, $request, $this->validateEvent($request));

        return redirect()->route('admin.events')->with('success', 'Data event berhasil diperbarui!');
    }

    public function destroyEvent($id)
    {
        Event::findOrFail($id)->delete();

        return redirect()->back()->with('success', 'Event berhasil dihapus!');
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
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
        ]);
    }

    private function saveEvent(Event $event, Request $request, array $data): void
    {
        unset($data['cover_image']);
        $path = null;

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('events', 'public');
            if (! $path) {
                throw ValidationException::withMessages(['cover_image' => 'Sampul gagal disimpan. Coba lagi.']);
            }
            $data['cover_image'] = 'storage/'.$path;
        }

        try {
            if (! $event->fill($data)->saveOrFail()) {
                throw new RuntimeException('Penyimpanan event dibatalkan.');
            }
        } catch (Throwable $error) {
            if ($path) {
                $this->deletePublicFile($path);
            }
            throw $error;
        }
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
        $request->validate([
            'title'      => 'required|string|max:255',
            'category'   => 'required|string|max:255',
            'excerpt'    => 'required|string',
            'content'    => 'nullable|string',
            'image_path' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('image_path')) {
            $imagePath = $request->file('image_path')->store('informasi', 'public');
        }

        Information::create([
            'title'      => $request->title,
            'category'   => $request->category,
            'excerpt'    => $request->excerpt,
            'content'    => $request->content,
            'image_path' => $imagePath,
            'is_active'  => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()->back()->with('success', 'Informasi baru berhasil ditambahkan!');
    }

    public function editInformasi($id)
    {
        $info = Information::findOrFail($id);
        return view('admin.informasi.edit', compact('info'));
    }

    public function updateInformasi(Request $request, $id)
    {
        $info = Information::findOrFail($id);

        $request->validate([
            'title'      => 'required|string|max:255',
            'category'   => 'required|string|max:255',
            'excerpt'    => 'required|string',
            'content'    => 'nullable|string',
            'image_path' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('image_path')) {
            if ($info->image_path && Storage::disk('public')->exists($info->image_path)) {
                Storage::disk('public')->delete($info->image_path);
            }
            $info->image_path = $request->file('image_path')->store('informasi', 'public');
        }

        $info->update([
            'title'      => $request->title,
            'category'   => $request->category,
            'excerpt'    => $request->excerpt,
            'content'    => $request->content,
            'image_path' => $info->image_path,
            'is_active'  => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.informasi')->with('success', 'Data informasi berhasil diperbarui!');
    }

    public function destroyInformasi($id)
    {
        $info = Information::findOrFail($id);

        if ($info->image_path && Storage::disk('public')->exists($info->image_path)) {
            Storage::disk('public')->delete($info->image_path);
        }

        $info->delete();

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
