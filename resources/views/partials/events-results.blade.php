<p data-result-count class="mb-3 text-sm text-slate-600">{{ $events->total() }} kegiatan ditemukan</p>

<section class="grid grid-cols-1 items-start gap-8 md:grid-cols-2 lg:grid-cols-3">
    @forelse ($events as $item)
        <a href="{{ url('/events/'.$item->slug) }}" class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:border-[#334EAC] hover:shadow-xl">
            <x-card-thumbnail :src="$item->cover_image" />
            <div class="space-y-2 p-6">
                <p class="text-xs font-medium text-slate-500">{{ $item->category }} · {{ $item->date_label ?: $item->date }}</p>
                <h2 class="text-xl font-black">{{ $item->title }}</h2>
                <p class="line-clamp-2 text-sm text-slate-600">{{ $item->excerpt }}</p>
            </div>
            <span class="mt-auto px-6 pb-6 text-sm font-bold text-[#334EAC]">Lihat Detail & Dokumentasi &rarr;</span>
        </a>
    @empty
        <x-catalog-empty-state message="Tidak ada kegiatan yang cocok."
            :reset-url="$q !== '' || $category !== '' ? route('events.index') : null" />
    @endforelse
</section>

{{ $events->links() }}
