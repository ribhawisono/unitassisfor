<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
        <title>Event & Kegiatan - Unitas Sistem Informasi</title>
    </x-slot:head>

    <x-navbar />

    <main x-data="reactiveCatalog({ pageName: 'page' })" class="mx-auto w-full max-w-7xl flex-1 space-y-10 px-6 py-12">
        <header class="space-y-3 text-center">
            <h1 class="text-3xl font-black text-slate-900 md:text-5xl">Event & Kegiatan Unitas</h1>
            <p class="text-sm text-slate-500 md:text-base">Kumpulan program kerja, dokumentasi, dan kegiatan mahasiswa Sistem Informasi Unindra.</p>
        </header>

        <form x-ref="filters" @submit.prevent="submit(false)" method="GET" action="{{ route('events.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <label class="grid min-w-0 flex-1 gap-1 text-sm font-semibold">
                Cari kegiatan
                <input name="q" type="search" value="{{ $q }}" @input.debounce.300ms="submit(true)" class="min-w-0 rounded-lg border p-3">
            </label>
            <label class="grid gap-1 text-sm font-semibold">
                Kategori
                <select name="category" @change="submit(false)" class="rounded-lg border p-3">
                    <option value="">Semua</option>
                    @foreach ($categories as $value)
                        <option value="{{ $value }}" @selected($category === $value)>{{ $value }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 text-sm font-semibold">
                Urutan
                <select name="sort" @change="submit(false)" class="rounded-lg border p-3">
                    <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                    <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
                </select>
            </label>
            <button class="rounded-lg bg-[#334EAC] px-5 py-3 font-semibold text-white">Cari</button>
        </form>

        <x-reactive-results :total="$events->total()">
            @include('partials.events-results')
        </x-reactive-results>
    </main>

    <x-footer />
</x-site-layout>
