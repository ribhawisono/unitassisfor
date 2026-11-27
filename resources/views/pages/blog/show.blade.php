<x-site-layout :seo="['title'=>$post['title'], 'description'=>\Illuminate\Support\Str::limit(strip_tags($post['excerpt'] ?? $post['description'] ?? $post['content'] ?? ''), 160), 'image'=>\App\Services\SeoMetadata::image($post['thumbnail'] ?? null), 'type'=>'article']" body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
        <title>{{ $post['title'] }} - Unitas Sistem Informasi</title>
    </x-slot:head>

    <x-navbar />

    <main class="flex-1 py-8 sm:py-12 px-4 sm:px-6 max-w-4xl mx-auto w-full space-y-8 sm:space-y-10">
        
        <!-- Tombol Kembali -->
        <div>
            <a href="{{ url('/blog') }}" class="inline-flex items-center gap-2 text-xs font-extrabold text-slate-500 hover:text-[#334EAC] transition-colors">
                ← Kembali ke Daftar Blog
            </a>
        </div>

        <!-- Detail Artikel -->
        <article class="bg-white rounded-2xl p-5 sm:p-8 md:p-12 border border-slate-200 shadow-xs space-y-6 sm:space-y-8">
            <div class="space-y-3 sm:space-y-4">
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                    <span class="px-3 py-1 rounded-full text-[11px] sm:text-xs font-black bg-[#334EAC]/10 text-[#334EAC] border border-[#334EAC]/10 uppercase">
                        {{ $post['category'] }}
                    </span>
                    <span class="text-xs font-bold text-slate-400 font-mono">{{ $post['date_label'] }}</span>
                    <span class="text-xs font-bold text-slate-400">• {{ $post['read_time'] }}</span>
                </div>

                <h1 class="text-2xl sm:text-3xl md:text-4xl font-black text-slate-900 tracking-tight leading-snug break-words">
                    {{ $post['title'] }}
                </h1>

                <p class="text-xs text-slate-500 font-semibold">
                    Ditulis oleh: <span class="text-slate-900 font-bold">{{ $post['author'] }}</span>
                </p>
            </div>

            <!-- Thumbnail Banner -->
            <div class="rounded-xl sm:rounded-2xl overflow-hidden h-52 sm:h-72 md:h-96 w-full bg-slate-100">
                <img src="{{ str_starts_with($post['thumbnail'], 'http') ? $post['thumbnail'] : asset($post['thumbnail']) }}" 
                     alt="{{ $post['title'] }}" 
                     class="w-full h-full object-cover">
            </div>

            <!-- Content HTML -->
            <div class="rich-content max-w-none text-slate-700 text-[15px] md:text-base leading-7 font-normal border-t border-slate-100 pt-6 [word-break:normal] [overflow-wrap:break-word] [&>p]:mb-4 [&>h2]:mt-8 [&>h2]:mb-3 [&>h2]:text-lg [&>h2]:sm:text-xl [&>h2]:font-extrabold [&>h2]:text-slate-900 [&>h2]:leading-snug [&>h3]:mt-6 [&>h3]:mb-2 [&>h3]:text-base [&>h3]:sm:text-lg [&>h3]:font-bold [&>h3]:text-slate-900 [&>h3]:leading-snug [&>ul]:my-4 [&>ul]:list-disc [&>ul]:pl-5 [&>ul]:space-y-2 [&>ol]:my-4 [&>ol]:list-decimal [&>ol]:pl-5 [&>ol]:space-y-2 [&>blockquote]:my-6 [&>blockquote]:border-l-4 [&>blockquote]:border-[#334EAC] [&>blockquote]:bg-slate-50 [&>blockquote]:px-4 [&>blockquote]:py-3 [&>blockquote]:rounded-r-xl [&>blockquote]:text-slate-700 [&>blockquote]:italic [&_a]:text-[#334EAC] [&_a]:font-semibold [&_a]:underline [&_a]:underline-offset-2">
                {!! \App\Support\ArticleHtml::sanitize($post['content']) !!}
            </div>

            @if (!empty($post['photos']))
                <div class="grid gap-4 sm:grid-cols-2 pt-2">
                    @foreach ($post['photos'] as $photo)
                        <img src="{{ $photo }}" alt="Foto tambahan untuk {{ $post['title'] }}"
                             loading="lazy" class="w-full rounded-xl">
                    @endforeach
                </div>
            @endif
        </article>

        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 text-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <span class="text-slate-600">Punya tulisan atau opini menarik untuk dibagikan?</span>
            <a href="{{ route('artikel.create') }}" class="font-bold text-[#334EAC] hover:underline focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                Kirim artikel ke Unitas SI →
            </a>
        </div>

        <!-- Rekomendasi Artikel Lain -->
        @if(!empty($relatedPosts))
            <section class="space-y-5 pt-2">
                <div class="border-b border-slate-200 pb-3">
                    <h2 class="text-lg sm:text-xl font-black text-slate-900">Artikel Terkait Lainnya</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
                    @foreach($relatedPosts as $rel)
                        <a href="{{ url('/blog/' . $rel['slug']) }}" class="group relative overflow-hidden bg-white rounded-2xl border border-slate-200 p-5 shadow-xs transition-all duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] flex flex-col justify-between gap-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                            <div class="absolute top-0 inset-x-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20"></div>

                            <div class="relative z-10 space-y-2">
                                <span class="text-[10px] font-black text-[#334EAC] uppercase tracking-wider block">{{ $rel['category'] }}</span>
                                <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-[#334EAC] transition-colors line-clamp-2 leading-snug">
                                    {{ $rel['title'] }}
                                </h3>
                            </div>

                            @if(!empty($rel['date_label']))
                                <span class="relative z-10 text-[11px] font-semibold text-slate-400 font-mono">
                                    {{ $rel['date_label'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

    </main>

    <x-footer />
</x-site-layout>