<p data-result-count class="mb-3 text-sm text-slate-600">{{ $events->total() }} kegiatan ditemukan</p>

<section class="grid min-h-[380px] grid-cols-1 items-start gap-8 md:grid-cols-2 lg:grid-cols-3">
    @forelse ($events as $item)
        <a href="{{ url('/events/'.$item->slug) }}" class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:border-[#334EAC] hover:shadow-xl">
            <div class="relative h-52 bg-slate-100">
                @if ($item->cover_image)
                    <img data-image-fallback loading="lazy" src="{{ $item->cover_image }}" alt="{{ $item->title }}" class="h-full w-full object-cover">
                @endif
                <span class="absolute left-4 top-4 rounded-full bg-[#334EAC] px-3 py-1 text-xs font-bold text-white">{{ $item->category }}</span>
            </div>
            <div class="space-y-2 p-6">
                <p class="text-xs text-slate-500">{{ $item->date_label ?: $item->date }}</p>
                <h2 class="text-xl font-black">{{ $item->title }}</h2>
                <p class="line-clamp-2 text-sm text-slate-600">{{ $item->excerpt }}</p>
            </div>
            <span class="mt-auto px-6 pb-6 text-sm font-bold text-[#334EAC]">Lihat Detail & Dokumentasi &rarr;</span>
        </a>
    @empty
        <div class="col-span-full py-12 text-center">
            Tidak ada kegiatan yang cocok.
            <a class="text-[#334EAC] underline" href="{{ route('events.index') }}">Hapus filter</a>
        </div>
    @endforelse
</section>

{{ $events->links() }}
