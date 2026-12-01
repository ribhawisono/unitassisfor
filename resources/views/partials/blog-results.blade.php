<p data-result-count class="mb-3 text-sm text-slate-600">{{ $posts->total() }} artikel ditemukan</p>
<!-- Grid Cards Blog -->
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 items-start">
            @forelse ($posts as $post)
                <a href="{{ url('/blog/'.$post['slug']) }}" class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-xl hover:border-[#334EAC] transition-all duration-300 flex flex-col justify-between group h-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                    <div class="space-y-4">
                        <x-card-thumbnail :src="!empty($post['thumbnail']) ? asset($post['thumbnail']) : null">
                            <span class="absolute top-4 left-4 bg-[#334EAC] text-white text-[10px] font-black px-3 py-1 rounded-full uppercase tracking-wider shadow-md">{{ $post['category'] ?? '' }}</span>
                        </x-card-thumbnail>

                        <div class="px-6 space-y-2">
                            <div class="flex items-center justify-between text-[11px] text-slate-400 font-semibold">
                                <span>{{ $post['date_label'] ?? '' }}</span>
                                <span>{{ $post['read_time'] ?? '' }}</span>
                            </div>
                            <h2 class="text-lg font-black text-slate-900 group-hover:text-[#334EAC] transition-colors leading-snug">{{ $post['title'] ?? '' }}</h2>
                            <p class="text-xs text-slate-500 font-medium leading-relaxed line-clamp-2">{{ $post['excerpt'] ?? '' }}</p>
                        </div>
                    </div>

                    <div class="p-6 pt-4 text-xs font-bold text-[#334EAC] flex items-center gap-1 group-hover:translate-x-1 transition-transform">
                        <span>Baca Selengkapnya</span>
                        &rarr;
                    </div>
                </a>
            @empty

            <x-catalog-empty-state message="Artikel tidak ditemukan."
                :reset-url="$search !== '' || $category !== '' ? route('blog.index') : null">
                @if ($search === '' && $category === '')
                    <a href="{{ route('artikel.create') }}" class="mt-3 inline-block text-[#334EAC] underline">Kirim artikel pertama</a>
                @endif
            </x-catalog-empty-state>
            @endforelse
        </section>

        {{ $posts->links() }}
