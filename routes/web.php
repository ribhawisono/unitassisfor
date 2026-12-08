<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Period;
use App\Models\Division;
use App\Models\Member;
use App\Models\Information;
use App\Http\Middleware\AdminContentPreview;
use App\Models\Event;
use App\Models\AcademicModule;
use App\Http\Controllers\ArticleSubmissionController;
use App\Http\Controllers\AcademicScheduleWorkspaceController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AspirasiController;
use App\Http\Controllers\PublicMediaController;

Route::get('/storage/{path}', PublicMediaController::class)->where('path', '.*')->name('public.media');

// -------------------------------------------------------------
// HOMEPAGE (Dengan Info Corner Random dari Database)
// -------------------------------------------------------------
Route::get('/', function () {
    $infoCorner = Information::published()->latest()->take(3)->get();
    return view('welcome', compact('infoCorner'));
});

// -------------------------------------------------------------
// ROUTE AUTHENTICATION (Login & Logout)
// -------------------------------------------------------------
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// -------------------------------------------------------------
// HALAMAN ABOUT (Prodi, Unitas & Struktural)
// -------------------------------------------------------------
Route::get('/about/prodi', function () {
    $curriculum = AcademicModule::curriculum();
    $academicFaqs = app(\App\Services\AcademicResolver::class)->faqs('prodi');
    return view('pages.prodi', compact('curriculum','academicFaqs'));
});

Route::get('/about/unitas', function () {
    $activePeriod = Period::where('is_active', true)->latest('id')->first();
    $memberCount = $activePeriod?->members()->count() ?? 0;
    $divisionCount = $activePeriod?->divisions()
        ->whereNotIn('divisions.name', ['Koordinator & BPH', 'Koordinator', 'BPH'])
        ->count() ?? 0;

    return view('pages.unitas', compact('activePeriod', 'memberCount', 'divisionCount'));
})->name('about.unitas');

Route::get('/about/struktural', function () {
    $periods = Period::where('is_published', true)->get();
    $allPeriodData = [];
    $selectedPeriod = request('periode') ? $periods->firstWhere('slug', request('periode')) : ($periods->firstWhere('is_active', true) ?? $periods->first());
    abort_if(request('periode') && !$selectedPeriod, 404);

    if ($selectedPeriod) {
        $selectedPeriod->load(['divisions', 'members.division']);
        $allPeriodData[$selectedPeriod->slug] = [
            'divisions' => $selectedPeriod->divisions->map(fn ($d) => [
                'id' => $d->slug,
                'full_name' => $d->full_name,
                'tupoksi' => $d->dutyLines($d->tupoksi),
                'name' => $d->name, 'banner' => $d->pivot->banner_image ? (Str::startsWith($d->pivot->banner_image, 'images/') ? asset($d->pivot->banner_image) : Storage::disk('public')->url($d->pivot->banner_image)) : asset('images/logo-unitas.png')
            ])->toArray(),
            'members' => $selectedPeriod->members->map(function (Member $m) {
                $primary = $m->primaryPortraitUrl();
                $secondary = Member::portraitUrl($m->photo_secondary) ?? $primary;

                return [
                    'id' => $m->id,
                    'division' => $m->division?->slug ?? '',
                    'role' => $m->role,
                    'name' => $m->name,
                    'photo_primary' => $primary,
                    'photo_secondary' => $secondary,
                    'tupoksi' => is_array($m->tupoksi) ? $m->tupoksi : [],
                ];
            })->toArray(),
        ];
    }

    $structure = [
        'periods' => $periods->map(fn($p) => [
            'id' => $p->slug,
            'label' => $p->label,
            'active' => (bool)$p->is_active, 'cabinet_name' => $p->cabinet_name, 'status' => $p->status
        ])->toArray(),
        'data' => $allPeriodData
    ];

    return view('pages.struktural', compact('structure', 'selectedPeriod'));
});

// -------------------------------------------------------------
// ROUTE GROUP: INFORMASI MAHASISWA (Satu Pintu Akademis)
// -------------------------------------------------------------
Route::get('/modul', [\App\Http\Controllers\PublicCatalogController::class, 'academic'])->name('modules.index');
Route::get('/modul/{module}/unduh', [\App\Http\Controllers\PublicCatalogController::class, 'downloadModule'])
    ->whereNumber('module')->name('modules.download');

Route::prefix('informasi')->group(function () {

    // Pusat Informasi Akademis (DB MySQL + JSON Kurikulum Modul)
    Route::get('/akademis', [\App\Http\Controllers\PublicCatalogController::class,'academic'])->name('academic.index');

    Route::get('/{information}', function (string $information) {
        $previewAllowed = request()->attributes->getBoolean('adminContentPreview');
        $info = Information::query()->unless($previewAllowed, fn ($query) => $query->published())->findOrFail($information);
        $adminPreview = ! $info->isEffectivelyPublished();

        return view('pages.informasi.show', compact('info', 'adminPreview'));
    })->whereNumber('information')->middleware(AdminContentPreview::class)->name('information.show');

    Route::redirect('/denah', '/informasi/denah-kampus');
    Route::get('/denah-kampus', function () {
        $denahList = \App\Services\ContentMigration::campuses();
        return view('pages.informasi.denah-kampus', compact('denahList'));
    });

    Route::get('/atribut', function () {
        $atributData = \App\Services\ContentMigration::attributes();
        return view('pages.informasi.atribut', compact('atributData'));
    });

});

// -------------------------------------------------------------
// ROUTE GROUP: EVENT & KEGIATAN UNITAS
// -------------------------------------------------------------
Route::prefix('events')->group(function () {

    Route::get('/', [\App\Http\Controllers\PublicCatalogController::class,'events'])->name('events.index');

    Route::get('/{slug}', function ($slug) {
        $previewAllowed = request()->attributes->getBoolean('adminContentPreview');
        $record = Event::query()->unless($previewAllowed, fn ($query) => $query->published())->where('slug', $slug)->first();
        $adminPreview = $record && ! $record->isEffectivelyPublished();
        if (!$record && !\App\Services\ContentMigration::imported('events') && !Event::withTrashed()->where('slug',$slug)->exists()) {
            $legacy = collect(\App\Services\ContentMigration::legacy('events'))->firstWhere('slug',$slug);
            if($legacy) $record = new Event($legacy);
        }
        abort_unless($record,404);
        $event = $record->toArray();
        $photos = collect($record->gallery ?? [])
            ->map(fn ($photo) => is_array($photo) ? ($photo['url'] ?? null) : $photo)
            ->filter(fn ($path) => is_string($path) && filled($path))
            ->map(fn ($path) => Event::mediaUrl($path));
        $documentationUrl = $record->documentationUrl();

        return view('pages.events.show', compact('event', 'photos', 'documentationUrl', 'adminPreview'));
    })->middleware(AdminContentPreview::class)->name('events.show');

});

// -------------------------------------------------------------
// ROUTE GROUP: PARTISIPASI & LAYANAN MAHASISWA
// -------------------------------------------------------------
Route::redirect('/aspirasi', '/kontak/aspirasi');

Route::prefix('kontak')->group(function () {

    Route::view('/', 'pages.kontak.index')->name('contact.index');

    Route::get('/aspirasi', [AspirasiController::class, 'create'])->name('aspirasi.create');
    Route::post('/aspirasi', [AspirasiController::class, 'store'])->middleware('throttle:5,1')->name('aspirasi.store');

    Route::get('/tulis-artikel', [ArticleSubmissionController::class, 'create'])->name('artikel.create');
    Route::post('/tulis-artikel', [ArticleSubmissionController::class, 'store'])->middleware('throttle:article-submissions')->name('artikel.store');

});

// -------------------------------------------------------------
// ROUTE GROUP: BLOG & BERITA UNITAS SI
// -------------------------------------------------------------
Route::prefix('blog')->group(function () {

    Route::get('/', [\App\Http\Controllers\PublicCatalogController::class, 'blog'])->name('blog.index');

    Route::get('/{slug}', function ($slug) {
        $previewAllowed = request()->attributes->getBoolean('adminContentPreview');
        $dbPost = \App\Models\Article::query()->unless($previewAllowed, fn ($query) => $query->published())
            ->where('slug', $slug)->first();

        if ($dbPost) {
            $post = [
                'title'       => $dbPost->title,
                'excerpt' => $dbPost->excerpt,
                'category'    => $dbPost->category,
                'author'      => $dbPost->author_name,
                'date_label'  => $dbPost->date_label ?: $dbPost->created_at->format('d M Y'),
                'read_time'   => $dbPost->read_time ?: $dbPost->reading_minutes.' min read',
                'thumbnail'   => \App\Services\SeoMetadata::image($dbPost->photo_primary),
                'content'     => $dbPost->content,
                'photos'      => collect([$dbPost->photo_secondary, $dbPost->photo_extra])
                    ->filter()
                    ->map(fn ($path) => \App\Services\SeoMetadata::image($path))
                    ->values()->all(),
            ];

            $relatedPosts = \App\Models\Article::published()->where('slug', '!=', $slug)->take(3)->get()->map(function($r) {
                return [
                    'title'     => $r->title,
                    'category'  => $r->category,
                    'slug'      => $r->slug,
                    'thumbnail' => \App\Services\SeoMetadata::image($r->photo_primary),
                    'excerpt'   => $r->excerpt
                ];
            });

            $adminPreview = ! $dbPost->isEffectivelyPublished();

            return view('pages.blog.show', compact('post', 'relatedPosts', 'adminPreview'));
        }

        abort_if(\App\Services\ContentMigration::imported('blog')
            || \App\Models\Article::where('slug', $slug)->exists(), 404);
        $blogPath = base_path('data/blog.json');
        $posts = file_exists($blogPath) ? json_decode(file_get_contents($blogPath), true) : [];
        $posts = collect($posts);
        $known = \App\Models\Article::whereIn('slug', $posts->pluck('slug'))->pluck('slug');
        $posts = $posts->whereNotIn('slug', $known);
        $post = $posts->firstWhere('slug', $slug);

        if (!$post) {
            abort(404);
        }

        $relatedPosts = $posts->where('slug', '!=', $slug)->take(3)->values()->all();

        return view('pages.blog.show', compact('post', 'relatedPosts'));
    })->middleware(AdminContentPreview::class)->name('blog.show');

});

// -------------------------------------------------------------
// ROUTE GROUP: PANEL ADMIN UNITAS SI (Protected Auth)
// -------------------------------------------------------------
Route::get('/informasi-akademik', [\App\Http\Controllers\PublicCatalogController::class, 'academic'])->name('exam.public');

Route::prefix('admin')->middleware(['auth', 'can:access-admin'])->group(function () {
    Route::controller(\App\Http\Controllers\ExamScheduleController::class)->group(function () {
        Route::get('jadwal-ujian', 'index')->name('admin.exams');
        Route::post('jadwal-ujian/import', 'import')->name('admin.exams.import');
        Route::post('jadwal-ujian', 'store')->name('admin.exams.store');
        Route::put('jadwal-ujian/{examSchedule}', 'update')->name('admin.exams.update');
        Route::delete('jadwal-ujian/{examSchedule}', 'destroy')->name('admin.exams.destroy');
    });

    Route::get('/activity-logs', [\App\Http\Controllers\AdminActivityLogController::class, 'index'])->name('admin.activity-logs');
    Route::post('/media/upload', [\App\Http\Controllers\MediaUploadController::class, 'store'])->middleware('throttle:30,1')->name('admin.media.upload');
    Route::get('/', [AdminController::class, 'index'])->name('admin.dashboard');
    Route::view('/panduan', 'admin.panduan')->name('admin.panduan');
    Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.dashboard.analytics');
    Route::get('/settings/export', [\App\Http\Controllers\HandoverController::class, 'export'])->name('admin.settings.export');
    Route::get('/content/{kind}', [\App\Http\Controllers\ContentAdminController::class,'index'])->name('admin.content.index');
    Route::post('/content/{kind}', [\App\Http\Controllers\ContentAdminController::class,'save'])->name('admin.content.store');
    Route::put('/content/{kind}/{id}', [\App\Http\Controllers\ContentAdminController::class,'save'])->whereNumber('id')->name('admin.content.update');
    Route::delete('/content/{kind}/{id}', [\App\Http\Controllers\ContentAdminController::class,'delete'])->whereNumber('id')->name('admin.content.delete');

    Route::put('/divisions/{division}/mandate', [\App\Http\Controllers\DivisionMandateController::class, 'update'])->name('admin.divisions.mandate');
    Route::post('/periods/{period}/divisions/{division}/banner', [\App\Http\Controllers\PeriodController::class, 'banner'])->whereNumber('division')->name('admin.periods.banner');
    Route::get('/periods', [\App\Http\Controllers\PeriodController::class, 'index'])->name('admin.periods');
    Route::post('/periods', [\App\Http\Controllers\PeriodController::class, 'save'])->name('admin.periods.store');
    Route::put('/periods/{period}', [\App\Http\Controllers\PeriodController::class, 'save'])->name('admin.periods.update');
    Route::delete('/periods/{period}', [\App\Http\Controllers\PeriodController::class, 'destroy'])->name('admin.periods.destroy');
    Route::post('/periods/{period}/activate', [\App\Http\Controllers\PeriodController::class, 'activate'])->name('admin.periods.activate');
    Route::get('/settings', [\App\Http\Controllers\SiteSettingsController::class, 'index'])->name('admin.settings');
    Route::get('/akademik', [\App\Http\Controllers\AcademicAdminController::class, 'schedules'])
        ->name('admin.academic.schedules');
    Route::prefix('/academic/schedules')->controller(AcademicScheduleWorkspaceController::class)->name('admin.academic.workspace.')->group(function () {
        Route::post('/rollover', 'rollover')->name('rollover');
        Route::post('/archive/{periodId}/restore', 'restore')->whereNumber('periodId')->name('restore');
        Route::post('/import', 'import')->name('import');
        Route::post('/workspace', 'open')->name('open');
        Route::get('/workspace/{classId}', 'show')->whereNumber('classId')->name('show');
        Route::post('/workspace/{classId}', 'store')->whereNumber('classId')->name('store');
        Route::put('/workspace/{classId}/{scheduleId}', 'update')->whereNumber(['classId', 'scheduleId'])->name('update');
        Route::delete('/workspace/{classId}/{scheduleId}', 'delete')->whereNumber(['classId', 'scheduleId'])->name('delete');
    });
    Route::get('/academic/{legacy}', [\App\Http\Controllers\AcademicAdminController::class, 'redirectLegacy'])
        ->whereIn('legacy', ['terms', 'classes', 'groups', 'schedules']);
    Route::get('/academic/{kind}', [\App\Http\Controllers\AcademicAdminController::class, 'index'])->whereIn('kind', ['timelines', 'faqs'])->name('admin.academic.index');
    Route::post('/academic/timelines/import', \App\Http\Controllers\CalendarImportController::class)->name('admin.calendar.import');
    Route::post('/academic/{kind}', [\App\Http\Controllers\AcademicAdminController::class, 'save'])->whereIn('kind', ['timelines', 'faqs'])->name('admin.academic.store');
    Route::put('/academic/{kind}/{id}', [\App\Http\Controllers\AcademicAdminController::class, 'save'])->whereIn('kind', ['timelines', 'faqs'])->whereNumber('id')->name('admin.academic.update');
    Route::delete('/academic/{kind}/{id}', [\App\Http\Controllers\AcademicAdminController::class, 'delete'])->whereIn('kind', ['timelines', 'faqs'])->whereNumber('id')->name('admin.academic.delete');

    Route::post('/settings/snapshot/restore', [\App\Http\Controllers\SiteSettingsController::class, 'restoreSnapshot'])
        ->name('admin.settings.snapshot.restore');
    Route::put('/settings', [\App\Http\Controllers\SiteSettingsController::class, 'update'])->name('admin.settings.update');
    Route::get('/aspirasi', [AspirasiController::class, 'index'])->name('admin.aspirasi');
    Route::patch('/aspirasi/{aspirasi}/review', [AspirasiController::class, 'review'])->name('admin.aspirasi.review');
    Route::delete('/aspirasi/{aspirasi}', [AspirasiController::class, 'destroy'])->name('admin.aspirasi.destroy');
    
    // Kurasi Artikel Request Mahasiswa
    Route::get('/submissions', [AdminController::class, 'submissions'])->name('admin.submissions');
    Route::get('/submissions/{id}', [AdminController::class, 'showSubmission'])->name('admin.submissions.show');
    Route::get('/submissions/{submission}/photos/{field}', [AdminController::class, 'submissionPhoto'])->name('admin.submissions.photo');
    Route::post('/submissions/{id}/approve', [AdminController::class, 'approveSubmission'])->name('admin.submissions.approve');
    Route::post('/submissions/{id}/reject', [AdminController::class, 'rejectSubmission'])->name('admin.submissions.reject');

    Route::patch('/{kind}/{id}/{action}', [AdminController::class, 'changePublication'])
        ->whereIn('kind', ['articles', 'events'])->whereNumber('id')
        ->whereIn('action', ['archive', 'republish'])->name('admin.publication.change');

    // Artikel Mandiri Admin (CRUD FULL)
    Route::get('/articles', [AdminController::class, 'articles'])->name('admin.articles');
    Route::get('/articles/create', [AdminController::class, 'createArticle'])->name('admin.articles.create');
    Route::post('/articles', [AdminController::class, 'storeArticle'])->name('admin.articles.store');
    Route::get('/articles/{id}/edit', [AdminController::class, 'editArticle'])->name('admin.articles.edit');
    Route::put('/articles/{id}', [AdminController::class, 'updateArticle'])->name('admin.articles.update');
    Route::delete('/articles/{id}', [AdminController::class, 'destroyArticle'])->name('admin.articles.destroy');

    // Kelola Pengurus Struktural (CRUD FULL)
    Route::get('/members', [AdminController::class, 'members'])->name('admin.members');
    Route::post('/members', [AdminController::class, 'storeMember'])->name('admin.members.store');
    Route::get('/members/{id}/edit', [AdminController::class, 'editMember'])->name('admin.members.edit');
    Route::put('/members/{id}', [AdminController::class, 'updateMember'])->name('admin.members.update');
    Route::delete('/members/{id}', [AdminController::class, 'destroyMember'])->name('admin.members.destroy');

    // Kelola Event & Kegiatan (CRUD FULL)
    Route::get('/events', [AdminController::class, 'events'])->name('admin.events');
    Route::post('/events', [AdminController::class, 'storeEvent'])->name('admin.events.store');
    Route::get('/events/{id}/edit', [AdminController::class, 'editEvent'])->name('admin.events.edit');
    Route::put('/events/{id}', [AdminController::class, 'updateEvent'])->name('admin.events.update');
    Route::delete('/events/{id}', [AdminController::class, 'destroyEvent'])->name('admin.events.destroy');

    // Kelola Informasi Akademis & Ensiklopedi (CRUD FULL)
    Route::get('/informasi', [AdminController::class, 'informasi'])->name('admin.informasi');
    Route::post('/informasi', [AdminController::class, 'storeInformasi'])->name('admin.informasi.store');
    Route::get('/informasi/{id}/edit', [AdminController::class, 'editInformasi'])->name('admin.informasi.edit');
    Route::put('/informasi/{id}', [AdminController::class, 'updateInformasi'])->name('admin.informasi.update');
    Route::delete('/informasi/{id}', [AdminController::class, 'destroyInformasi'])->name('admin.informasi.destroy');

    // Kelola Upload Modul Perkuliahan .ZIP Per Semester
    Route::get('/modul', [AdminController::class, 'modul'])->name('admin.modul');
    Route::post('/modul/{semester}/upload', [AdminController::class, 'uploadModul'])->whereNumber('semester')->name('admin.modul.upload');
    Route::delete('/modul/{semester}/delete', [AdminController::class, 'deleteModul'])->whereNumber('semester')->name('admin.modul.delete');
});

// -------------------------------------------------------------
// ROUTE LAINNYA (Coming Soon)
// -------------------------------------------------------------
foreach (['voting'=>'vote','oprec'=>'users','shop'=>'bag'] as $feature=>$icon) {
    Route::get('/'.$feature, function (\App\Services\SiteSettings $settings) use ($feature,$icon) {
        $value=$settings->get('feature_'.$feature);
        return view('pages.coming-soon',['title'=>$value['title'],'icon'=>$icon,'subtitle'=>$value['description'],'status'=>$value['coming_soon'] ? $value['status'] : null,'actionLabel'=>$value['coming_soon'] ? 'Hubungi pengurus' : $value['cta'],'actionRoute'=>'contact.index','destination'=>$value['coming_soon'] ? null : $value['destination']]);
    })->name('feature.'.$feature);
}
Route::redirect('/recruitment','/oprec');
Route::redirect('/store','/shop');

Route::get('/sitemap.xml', \App\Http\Controllers\SitemapController::class)->name('sitemap');
