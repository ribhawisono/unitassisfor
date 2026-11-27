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

        <x-catalog-filters :action="route('events.index')" :categories="$categories" :category="$category" :sort="$sort" :search="$q" search-label="Cari kegiatan" />

        <x-reactive-results :total="$events->total()">
            @include('partials.events-results')
        </x-reactive-results>
    </main>

    <x-footer />
</x-site-layout>
