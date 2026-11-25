<x-site-layout body-class="bg-slate-100 text-slate-800 antialiased">
    <x-slot:head>{{ $head ?? '' }}</x-slot:head>

    <div class="min-h-screen md:flex">
        <x-admin-sidebar />
        <main class="min-w-0 flex-1 space-y-8 p-4 sm:p-6 lg:p-10">
            {{ $slot }}
        </main>
    </div>
</x-site-layout>
