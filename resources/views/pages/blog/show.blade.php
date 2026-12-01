<x-site-layout :seo="['title'=>$post['title'], 'description'=>\Illuminate\Support\Str::limit(strip_tags($post['excerpt'] ?? $post['description'] ?? $post['content'] ?? ''), 160), 'image'=>\App\Services\SeoMetadata::image($post['thumbnail'] ?? null), 'type'=>'article']" body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <title>{{ $post['title'] }} - Unitas Sistem Informasi</title>
    </x-slot:head>


    <x-navbar />
    @if ($adminPreview ?? false)
        <x-admin-preview-notice />
    @endif

    <main class="flex-1 py-12 px-6 max-w-4xl mx-auto w-full space-y-10">
        
        <!-- Tombol Kembali -->
        <div>
            <a href="{{ url('/blog') }}" class="inline-flex items-center gap-2 text-xs font-extrabold text-slate-500 hover:text-[#334EAC] transition-colors">
                &larr; Kembali ke Daftar Blog
            </a>
        </div>

        <!-- Detail Artikel -->
        <article class="bg-white rounded-2xl p-8 md:p-12 border border-slate-200 shadow-xs space-y-8">
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <span class="px-3.5 py-1 rounded-full text-xs font-black bg-[#334EAC]/10 text-[#334EAC] border border-[#334EAC]/10 uppercase">
                        {{ $post['category'] }}
                    </span>
                    <span class="text-xs font-bold text-slate-400 font-mono">{{ $post['date_label'] }}</span>
                    <span class="text-xs font-bold text-slate-400">• {{ $post['read_time'] }}</span>
                </div>

                <h1 class="text-3xl md:text-4xl font-black text-slate-900 tracking-tight leading-snug">
                    {{ $post['title'] }}
                </h1>

                <p class="text-xs text-slate-500 font-semibold">
                    Ditulis oleh: <span class="text-slate-900 font-bold">{{ $post['author'] }}</span>
                </p>
            </div>

            <!-- Thumbnail Banner -->
            <div class="rounded-2xl overflow-hidden h-72 md:h-96 w-full bg-slate-100">
                <img data-image-fallback src="{{ str_starts_with($post['thumbnail'], 'http') ? $post['thumbnail'] : asset($post['thumbnail']) }}"
                     alt="{{ $post['title'] }}" 
                     class="w-full h-full object-cover">
            </div>

            <!-- Content HTML -->
            <div class="rich-content prose prose-slate max-w-none text-slate-700 text-sm md:text-base leading-relaxed space-y-4 font-medium border-t border-slate-100 pt-6">
                {!! \App\Support\ArticleHtml::sanitize($post['content']) !!}
            </div>
            @if (!empty($post['photos']))
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($post['photos'] as $photo)
                        <img data-image-fallback src="{{ $photo }}" alt="Foto tambahan untuk {{ $post['title'] }}"
                             loading="lazy" class="w-full rounded-xl">
                    @endforeach
                </div>
            @endif
        </article>
        <p class="rounded-xl border border-slate-200 p-5 text-sm">
            Punya tulisan untuk dibagikan?
            <a href="{{ route('artikel.create') }}" class="font-bold text-[#334EAC] underline focus-visible:ring-2 focus-visible:ring-[#334EAC]">Kirim artikel ke Unitas SI</a>
        </p>

<!-- Rekomendasi Artikel Lain -->
        @if(!empty($relatedPosts))
            <section class="space-y-6 pt-6">
                <div class="border-b border-slate-200 pb-4">
                    <h2 class="text-xl font-black text-slate-900">Artikel Terkait Lainnya</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($relatedPosts as $rel)
                        <a href="{{ url('/blog/' . $rel['slug']) }}" class="group relative overflow-hidden bg-white rounded-2xl border border-slate-200 p-5 shadow-xs transition-all duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] space-y-3 block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                            
                            {{-- Garis Aksen Hover Bergerak dari Atas --}}
                            <div class="absolute top-0 inset-x-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20"></div>

                            <div class="relative z-10 space-y-2">
                                <span class="text-[10px] font-black text-[#334EAC] uppercase tracking-wider block">{{ $rel['category'] }}</span>
                                <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-[#334EAC] transition-colors line-clamp-2">
                                    {{ $rel['title'] }}
                                </h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

    </main>

    <x-footer />
</x-site-layout>
