<x-site-layout body-class="w-full min-h-screen bg-white text-slate-900 antialiased selection:bg-[#334EAC] selection:text-white overflow-x-hidden">
    <x-slot:head>
    <meta name="description" content="Website Resmi Unitas Sistem Informasi - Wadah kreasi, inovasi, dan kolaborasi mahasiswa Sistem Informasi.">

    <title>Unitas Sistem Informasi</title>
    <style>

        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }
        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
    </x-slot:head>

    <div class="w-full min-h-screen bg-white flex flex-col">
        <x-navbar />

        <main class="w-full flex-1">
            <x-hero />
            <x-quick-access />
            <x-info-corner :infoCorner="$infoCorner" />
            <x-event-terdekat />
            <x-about-section />
            <x-blog-section />
            <x-sisformerch-section />
            <x-faq />
        </main>

        <x-footer />
    </div>
</x-site-layout>
