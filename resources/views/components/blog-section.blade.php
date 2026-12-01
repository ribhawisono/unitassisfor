@props([
    'data' => null,
    'posts' => null,
])

@php
    if (!$posts) {
        $dbArticles = collect();
        if (class_exists(\App\Models\Article::class)) {
            $dbArticles = \App\Models\Article::published()->latest()->orderByDesc('id')->limit(3)->get(['id', 'slug', 'title', 'created_at', 'photo_primary', 'excerpt', 'category'])->map(function ($item) {
                return [
                    'id'          => 'db-' . $item->id,
                    'slug'        => $item->slug,
                    'title'       => $item->title,
                    'category'    => $item->category,
                    'date'        => $item->created_at ? $item->created_at->format('d M Y') : '',
                    'thumbnail'   => \App\Services\SeoMetadata::image($item->photo_primary),
                    'excerpt'     => $item->excerpt,
                ];
            });
        }

        $blogPath = base_path('data/blog.json');
        $jsonArticles = !\App\Services\ContentMigration::imported('blog') && file_exists($blogPath) ? json_decode(file_get_contents($blogPath), true) : [];
        $legacyArticles = collect($jsonArticles);
        $known = $legacyArticles->isEmpty() ? [] : \App\Models\Article::whereIn('slug', $legacyArticles->pluck('slug'))->pluck('slug');
        $mappedJson = $legacyArticles->whereNotIn('slug', $known)->map(function ($item) {
            return [
                'id'        => $item['id'] ?? null,
                'slug'      => $item['slug'] ?? '',
                'title'     => $item['title'] ?? '',
                'category'  => $item['category'] ?? 'Blog',
                'date'      => $item['date_label'] ?? $item['date'] ?? '',
                'thumbnail' => \App\Services\SeoMetadata::image($item['thumbnail'] ?? null),
                'excerpt'   => $item['excerpt'] ?? '',
            ];
        });

        $posts = $dbArticles->concat($mappedJson)->take(3);
    }
@endphp

@if(count($posts) > 0)
<section id="blog" class="w-full max-w-[1440px] px-6 lg:px-12 py-16 mx-auto" aria-labelledby="blog-section-title">

    {{-- Section Header --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 md:mb-10 gap-4">
        <div>
            <h2 id="blog-section-title" class="text-2xl sm:text-3xl md:text-4xl font-black text-slate-900">
                Blog Terbaru
            </h2>
        </div>
        <p class="text-xs sm:text-sm font-medium text-slate-600 max-w-md leading-relaxed md:text-right">
            Artikel menarik, tutorial teknologi, dan rangkuman kegiatan dari mahasiswa Sistem Informasi.
        </p>
    </div>

    {{-- Blog Card Grid (3 cards) --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
        @foreach($posts as $post)
            <article class="group relative overflow-hidden bg-white rounded-xl border border-slate-200 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC] flex flex-col justify-between">
                <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>

                <div class="relative z-10">
                    {{-- Thumbnail photo or navy box --}}
                    <a href="{{ url('/blog/' . ($post['slug'] ?? '')) }}" class="block overflow-hidden aspect-video w-full bg-slate-100" tabindex="-1" aria-hidden="true">
                        @if(!empty($post['thumbnail']))
                            <img data-image-fallback loading="lazy" decoding="async" src="{{ $post['thumbnail'] }}"
                                 alt="{{ $post['title'] }}"
                                 class="w-full h-full object-cover object-center"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                            <div class="hidden w-full h-full bg-[#072B63]"></div>
                        @else
                            <div class="w-full h-full bg-[#072B63]"></div>
                        @endif
                    </a>

                    {{-- Card Body --}}
                    <div class="p-6">
                        {{-- Meta: Plain Category & Date --}}
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="text-sm font-semibold text-[#334EAC]">
                                {{ $post['category'] }}
                            </span>
                            <time class="text-xs text-slate-600 font-medium">
                                {{ $post['date'] }}
                            </time>
                        </div>

                        {{-- Title --}}
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug mb-2 line-clamp-2 transition-colors group-hover:text-[#334EAC]">
                            <a href="{{ url('/blog/' . ($post['slug'] ?? '')) }}" class="transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                                {{ $post['title'] }}
                            </a>
                        </h3>

                        {{-- One line of excerpt --}}
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed truncate">
                            {{ $post['excerpt'] }}
                        </p>
                    </div>
                </div>

                {{-- Card Footer --}}
                <div class="px-6 pb-6 pt-2 flex items-center justify-between">
                    <a href="{{ url('/blog/' . ($post['slug'] ?? '')) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#334EAC] hover:text-[#072B63] transition-colors">
                        <span>Baca selengkapnya</span>
                        <span class="transition-transform duration-300 group-hover:translate-x-1.5">&rarr;</span>
                    </a>
                </div>
            </article>
        @endforeach
    </div>

    {{-- View All Link --}}
    <div class="mt-10 md:mt-12 text-center">
        <a href="{{ url('/blog') }}"
           class="inline-flex items-center gap-2 px-6 py-3 rounded-lg text-sm font-semibold text-white bg-[#072B63] hover:bg-[#334EAC] transition-colors">
            <span>Lihat semua artikel</span>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25 21 12m0 0-3.75 3.75M21 12H3" />
            </svg>
        </a>
    </div>

</section>
@endif
