<?php

namespace App\Http\Controllers;

use App\Models\AcademicModule;
use App\Models\Article;
use App\Models\Event;
use App\Models\Information;
use App\Services\AcademicPeriods;
use App\Services\AcademicResolver;
use App\Services\ContentMigration;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class PublicCatalogController extends Controller
{
    public function blog(Request $request)
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $category = is_string($request->query('category')) ? $request->query('category') : '';
        $sort = $request->query('sort') === 'oldest' ? 'oldest' : 'newest';
        $perPage = 6;
        $archivePath = base_path('data/blog.json');
        $legacyPosts = collect(! ContentMigration::imported('blog') && is_file($archivePath)
            ? json_decode(file_get_contents($archivePath), true, flags: JSON_THROW_ON_ERROR)
            : []);
        $existingSlugs = $legacyPosts->isEmpty() ? [] : Article::whereIn('slug', $legacyPosts->pluck('slug'))->pluck('slug')->all();
        $legacyPosts = $legacyPosts->reject(fn ($post) => in_array($post['slug'], $existingSlugs, true))->values();
        $categories = $legacyPosts->pluck('category')->merge(Article::published()->distinct()->pluck('category'))->push('Mahasiswa')->unique()->values();

        $legacyPosts = $legacyPosts->filter(fn ($post) => ($category === '' || ($post['category'] ?? '') === $category)
            && ($search === ''
                || Str::contains($post['title'] ?? '', $search, ignoreCase: true)
                || Str::contains($post['excerpt'] ?? '', $search, ignoreCase: true))
        )->values();

        // Published database articles precede the archive; combined offsets keep page boundaries stable.
        $articleQuery = Article::published()->when(
            $category !== '',
            fn ($query) => $query->where('category', $category)
        );

        if ($search !== '') {
            $like = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $articleQuery->whereRaw("(title LIKE ? ESCAPE '!' OR excerpt LIKE ? ESCAPE '!')", [$like, $like]);
        }

        $databaseCount = $articleQuery->count();
        $total = $databaseCount + $legacyPosts->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $request->integer('page', 1)), $lastPage);
        $offset = ($page - 1) * $perPage;
        $posts = collect();

        $mapArticle = fn ($article) => [
            'slug' => $article->slug, 'title' => $article->title, 'excerpt' => $article->excerpt,
            'category' => $article->category,
            'read_time' => $article->read_time ?: $article->reading_minutes.' min read',
            'date_label' => $article->date_label ?: $article->created_at->format('d M Y'),
            'thumbnail' => \App\Services\SeoMetadata::image($article->photo_primary),
        ];
        $columns = ['title', 'slug', 'excerpt', 'photo_primary', 'created_at', 'reading_minutes', 'category', 'date_label', 'read_time'];
        if ($sort === 'oldest') {
            // Reverse the archive boundary as well as DB ordering; never duplicate rows across pages.
            $posts = $legacyPosts->reverse()->values()->slice($offset, $perPage)->values();
            $remaining = $perPage - $posts->count();
            if ($remaining > 0) {
                $posts = $posts->concat($articleQuery->oldest()->orderBy('id')
                    ->offset(max(0, $offset - $legacyPosts->count()))->limit($remaining)->get($columns)->map($mapArticle));
            }
        } else {
            if ($offset < $databaseCount) {
                $posts = $articleQuery->latest()->orderByDesc('id')->offset($offset)
                    ->limit($perPage)->get($columns)->map($mapArticle);
            }
            $posts = $posts->concat($legacyPosts->slice(max(0, $offset - $databaseCount), $perPage - $posts->count()));
        }
        $paginator = new LengthAwarePaginator($posts, $total, $perPage, $page, [
            'path' => $request->url(),
            'pageName' => 'page',
        ]);
        $paginator->appends($request->except('page'));
        $data = compact('paginator', 'search', 'category', 'categories', 'sort');
        $data['posts'] = $paginator;

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('partials.blog-results', $data)->render(),
                'query' => ['q' => $search, 'category' => $category, 'sort' => $sort, 'page' => $page],
                'pagination' => [
                    'page' => $page,
                    'last_page' => $paginator->lastPage(),
                    'total' => $total,
                    'per_page' => $perPage,
                ],
            ]);
        }

        return view('pages.blog.index', $data);
    }

    public function events(Request $request)
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $category = is_string($request->query('category')) ? $request->query('category') : '';
        $sort = $request->query('sort') === 'oldest' ? 'oldest' : 'newest';
        $query = Event::published()->when($category !== '', fn ($builder) => $builder->where('category', $category));

        if ($search !== '') {
            $like = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("(title LIKE ? ESCAPE '!' OR excerpt LIKE ? ESCAPE '!')", [$like, $like]);
        }

        $perPage = 6;
        $query->orderBy('date', $sort === 'oldest' ? 'asc' : 'desc')->orderBy('id');
        $categories = Event::published()->select('category')->distinct()->orderBy('category')->pluck('category');
        $requestedPage = $request->integer('page', 1);
        $resolvePage = fn (int $total) => min(max(1, $requestedPage), max(1, (int) ceil($total / $perPage)));
        if (ContentMigration::imported('events')) {
            $total = $query->count();
            $events = $query->paginate($perPage, page: $resolvePage($total), total: $total)->withQueryString();
        } else {
            $legacy = collect(ContentMigration::legacy('events'));
            $known = Event::withTrashed()->whereIn('slug', $legacy->pluck('slug'))->pluck('slug')->all();
            $legacy = $legacy->reject(fn ($row) => in_array($row['slug'], $known, true));
            $categories = $categories->merge($legacy->pluck('category'))->unique()->sort()->values();
            $legacy = $legacy->filter(fn ($row) => ($category === '' || $row['category'] === $category) && ($search === '' || Str::contains($row['title'].' '.($row['excerpt'] ?? ''), $search, ignoreCase: true)))->map(fn ($row) => new Event($row));
            $merged = $query->get()->concat($legacy)->sortBy('date', SORT_REGULAR, $sort === 'newest')->values();
            $page = $resolvePage($merged->count());
            $events = (new LengthAwarePaginator($merged->forPage($page, $perPage), $merged->count(), $perPage, $page, ['path' => $request->url()]))->withQueryString();
        }
        $data = compact('events', 'categories', 'category', 'sort');
        $data['q'] = $search;

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('partials.events-results', $data)->render(),
                'query' => [
                    'q' => $search,
                    'category' => $category,
                    'sort' => $sort,
                    'page' => $events->currentPage(),
                ],
                'pagination' => [
                    'page' => $events->currentPage(),
                    'last_page' => $events->lastPage(),
                    'total' => $events->total(),
                    'per_page' => $perPage,
                ],
            ]);
        }

        if ($requestedPage !== $events->currentPage()) {
            return redirect()->to($request->fullUrlWithQuery(['page' => $events->currentPage()]));
        }

        return view('pages.events.index', $data);
    }

    public function downloadModule(AcademicModule $module)
    {
        $disk = Storage::disk('public');
        $path = $module->module_path;
        abort_unless($path && $disk->exists($path), 404);

        return $disk->download($path, "modul-semester-{$module->semester}.zip");
    }

    public function academic(Request $request)
    {
        $curriculum = AcademicModule::curriculum();
        $search = is_string($request->query('module_q')) ? trim($request->query('module_q')) : '';
        $semester = is_string($request->query('module_semester')) ? $request->query('module_semester') : '';
        $filteredModules = collect($curriculum)->filter(fn ($item) => ($semester === '' || (string) $item['semester'] === $semester)
            && ($search === '' || Str::contains(
                collect($item['courses'])->map(fn ($course) => $course['name'].' '.$course['code'])->implode(' '),
                $search,
                ignoreCase: true
            ))
        )->values();

        $perPage = 4;
        $lastPage = max(1, (int) ceil($filteredModules->count() / $perPage));
        $page = min(max(1, $request->integer('module_page', 1)), $lastPage);
        $modules = new LengthAwarePaginator($filteredModules->forPage($page, $perPage), $filteredModules->count(), $perPage, $page, [
            'path' => $request->url(),
            'pageName' => 'module_page',
        ]);
        $modules->appends($request->except('module_page'))->fragment('kurikulum');
        $data = [
            'modules' => $modules,
            'curriculum' => $curriculum,
            'moduleSearch' => $search,
            'moduleSemester' => $semester,
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('partials.modules-results', $data)->render(),
                'query' => [
                    'module_q' => $search,
                    'module_semester' => $semester,
                    'module_page' => $page,
                    'preserved' => collect($request->query())
                        ->except(['module_q', 'module_semester', 'module_page'])
                        ->all(),
                    'fragment' => 'kurikulum',
                ],
                'pagination' => [
                    'page' => $page,
                    'last_page' => $modules->lastPage(),
                    'total' => $modules->total(),
                    'per_page' => $perPage,
                ],
            ]);
        }

        $informasi = Information::published()->latest()->get();
        $academic = app(AcademicResolver::class);
        $term = AcademicPeriods::current();
        $jadwalAll = $term && $term->published_at === null ? ['kelas' => []] : $academic->schedules($term);
        $scheduleParity = $term->term ?? strtolower($jadwalAll['semester_berjalan'] ?? 'ganjil');
        $scheduleClasses = AcademicPeriods::classMap($scheduleParity, $term->cohort_classes ?? null);
        $jadwalAll['kelas'] = array_values(array_filter($jadwalAll['kelas'], fn ($class) => isset($scheduleClasses[$class['semester']])));
        $academicFaqs = $academic->faqs('akademis');
        $academicTimelines = collect($academic->timelines());

        return view('pages.informasi.akademis', $data + \App\Services\ExamScheduleCatalog::forPage($request) + compact(
            'informasi',
            'jadwalAll',
            'scheduleClasses',
            'academicFaqs',
            'academicTimelines'
        ));
    }
}
