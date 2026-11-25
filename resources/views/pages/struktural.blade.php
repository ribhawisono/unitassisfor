<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <meta name="description" content="Struktural Kepengurusan Unitas Sistem Informasi">

    <title>Struktural Organisasi - Unitas Sistem Informasi</title>
    </x-slot:head>


    <!-- Navbar Component -->
    <x-navbar />

    <!-- Main Content khusus Struktural -->
    <main class="w-full flex-1">
        @include('structure')
    </main>

    <!-- Footer Component -->
    <x-footer variant="light" />
</x-site-layout>
