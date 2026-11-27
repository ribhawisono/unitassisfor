<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <title>Blog & Berita - Unitas Sistem Informasi</title>
    </x-slot:head>


    <x-navbar />

    <main x-data="reactiveCatalog({ pageName: 'page' })" class="flex-1 py-12 px-6 max-w-7xl mx-auto w-full space-y-10">
        <!-- Header Section -->
        <section class="text-center space-y-3">
            <h1 class="text-3xl md:text-5xl font-black text-slate-900 tracking-tight">
                Blog & Artikel Unitas
            </h1>
            <p class="text-slate-500 text-sm md:text-base max-w-2xl mx-auto font-medium">
                Wawasan, tutorial teknologi, kabar kampus, serta kiat pengembangan karir mahasiswa SI.
            </p>
        </section>

        <form x-ref="filters" @submit.prevent="submit(false)" method="GET" action="{{ route('blog.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <label class="grid w-full min-w-0 gap-1 text-sm font-bold">Kategori
                <select name="category" @change="submit(false)" class="w-full min-w-0 rounded-xl border border-slate-300 p-2">
                    <option value="">Semua</option>
                    @foreach ($categories as $value)
                        <option @selected($category === $value)>{{ $value }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid w-full min-w-0 gap-1 text-sm font-bold">Cari artikel
                <input type="search" name="q" @input.debounce.300ms="submit(true)" value="{{ $search }}" class="w-full min-w-0 rounded-xl border border-slate-300 p-2">
            </label>
            <button class="w-full min-w-0 rounded-xl bg-[#334EAC] px-4 py-2 text-sm font-bold text-white">Cari</button>
        </form>

        <x-reactive-results :total="$posts->total()">
            @include('partials.blog-results')
        </x-reactive-results>
    </main>

    <x-footer />
</x-site-layout>
