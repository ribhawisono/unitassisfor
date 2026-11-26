<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $category = is_string($request->query('category')) ? $request->query('category') : '';
        $perPage = 6;
        $archive = base_path('data/blog.json');
        $legacy = collect(is_file($archive) ? json_decode(file_get_contents($archive), true, flags: JSON_THROW_ON_ERROR) : []);
        $categories = $legacy->pluck('category')->push('Mahasiswa')->unique()->values();
        $legacy = $legacy->filter(fn ($post) =>
            ($category === '' || $post['category'] === $category)
            && ($search === '' || Str::contains($post['title'], $search, ignoreCase: true)
                || Str::contains($post['excerpt'] ?? '', $search, ignoreCase: true))
        )->values();
        $query = Article::query()->when($category !== '' && $category !== 'Mahasiswa', fn ($q) => $q->whereRaw('1 = 0'));
        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("(title LIKE ? ESCAPE '!' OR excerpt LIKE ? ESCAPE '!')", [$pattern, $pattern]);
        }

        // Published articles precede the legacy archive, including on pages spanning both sources.
        $dbCount = $query->count();
        $total = $dbCount + $legacy->count();
        $page = min(LengthAwarePaginator::resolveCurrentPage(), max(1, (int) ceil($total / $perPage)));
        $offset = ($page - 1) * $perPage;
        $items = collect();
        if ($offset < $dbCount) {
            $items = $query->latest()->orderByDesc('id')->offset($offset)->limit($perPage)
                ->get(['title', 'slug', 'excerpt', 'photo_primary', 'created_at', 'reading_minutes'])
                ->map(fn ($article) => [
                    'slug' => $article->slug,
                    'title' => $article->title,
                    'excerpt' => $article->excerpt,
                    'category' => 'Mahasiswa',
                    'read_time' => $article->reading_minutes.' min read',
                    'date_label' => $article->created_at->format('d M Y'),
                    'thumbnail' => Str::startsWith($article->photo_primary, ['images/', 'storage/'])
                        ? $article->photo_primary : 'storage/'.$article->photo_primary,
                ]);
        }
        $items = $items->concat($legacy->slice(max(0, $offset - $dbCount), $perPage - $items->count()));
        $posts = (new LengthAwarePaginator($items, $total, $perPage, $page, ['path' => $request->url()]))->withQueryString();

        return view('pages.blog.index', compact('posts', 'search', 'category', 'categories'));
    }
}
