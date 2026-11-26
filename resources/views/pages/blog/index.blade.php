<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <title>Blog & Berita - Unitas Sistem Informasi</title>
    </x-slot:head>


    <x-navbar />

    <main class="flex-1 py-12 px-6 max-w-7xl mx-auto w-full space-y-10">
        <!-- Header Section -->
        <section class="text-center space-y-3">
            <h1 class="text-3xl md:text-5xl font-black text-slate-900 tracking-tight">
                Blog & Artikel Unitas
            </h1>
            <p class="text-slate-500 text-sm md:text-base max-w-2xl mx-auto font-medium">
                Wawasan, tutorial teknologi, kabar kampus, serta kiat pengembangan karir mahasiswa SI.
            </p>
        </section>

        <form method="GET" action="{{ route('blog.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <label class="grid gap-1 text-sm font-bold">Kategori
                <select name="category" class="rounded-xl border border-slate-300 p-2">
                    <option value="">Semua</option>
                    @foreach ($categories as $value)
                        <option @selected($category === $value)>{{ $value }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid flex-1 gap-1 text-sm font-bold">Cari artikel
                <input type="search" name="q" value="{{ $search }}" class="min-w-0 rounded-xl border border-slate-300 p-2">
            </label>
            <button class="rounded-xl bg-[#334EAC] px-4 py-2 text-sm font-bold text-white">Cari</button>
        </form>

        <!-- Grid Cards Blog -->
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 min-h-[380px] items-start">
            @forelse ($posts as $post)
                <a href="{{ url('/blog/'.$post['slug']) }}" class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-xl hover:border-[#334EAC] transition-all duration-300 flex flex-col justify-between group h-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                    <div class="space-y-4">
                        <div class="relative h-48 w-full overflow-hidden bg-slate-100">
                            <img loading="lazy" decoding="async" src="{{ asset($post['thumbnail']) }}" alt="{{ $post['title'] }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <span class="absolute top-4 left-4 bg-[#334EAC] text-white text-[10px] font-black px-3 py-1 rounded-full uppercase tracking-wider shadow-md">{{ $post['category'] ?? '' }}</span>
                        </div>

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

            <div class="col-span-full py-16 text-center text-slate-400 font-bold text-sm">
                Artikel tidak ditemukan.
                @if ($search !== '' || $category !== '')
                    <p class="mt-2">Pencarian {{ $search }} {{ $category }}</p>
                    <a href="{{ route('blog.index') }}" class="mt-3 inline-block text-[#334EAC] underline focus-visible:ring-2 focus-visible:ring-[#334EAC]">Hapus filter</a>
                @else
                    <a href="{{ route('artikel.create') }}" class="mt-3 block text-[#334EAC] underline focus-visible:ring-2 focus-visible:ring-[#334EAC]">Kirim artikel pertama</a>
                @endif
            </div>
            @endforelse
        </section>

        {{ $posts->links() }}
    </main>

    <x-footer />
</x-site-layout>
