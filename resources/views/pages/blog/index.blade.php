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

        <x-catalog-filters :action="route('blog.index')" :categories="$categories" :category="$category" :sort="$sort" :search="$search" search-label="Cari artikel" />

        <x-reactive-results :total="$posts->total()">
            @include('partials.blog-results')
        </x-reactive-results>
    </main>

    <x-footer />
</x-site-layout>
