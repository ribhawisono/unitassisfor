<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <title>{{ $title }} - Unitas Sistem Informasi</title>
    </x-slot:head>


    <x-navbar />

    <main class="flex-1 flex items-center justify-center py-20 px-6 max-w-7xl mx-auto w-full">
        
        <div class="bg-white rounded-3xl p-8 md:p-16 border border-slate-200 shadow-xs text-center space-y-8 max-w-2xl mx-auto">
            
            <!-- Title & Subtitle (Clean Tanpa Badge Sampingan) -->
            <div class="space-y-3">
                <h1 class="text-3xl md:text-5xl font-black text-slate-900 tracking-tight">
                    {{ $title }}
                </h1>
                <p class="text-slate-500 text-sm md:text-base font-medium leading-relaxed">
                    {{ $subtitle }}
                </p>
            </div>

            <p class="rounded-xl border border-[#334EAC]/15 bg-[#334EAC]/5 px-4 py-3 text-sm font-bold text-[#334EAC]">
                {{ $status }}
            </p>

            <!-- Button Back to Home (Warna Kontras & Jelas Tanpa Harus Hover) -->
            <div class="pt-2 flex justify-center">
                <a href="{{ url('/') }}" class="inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-full bg-[#334EAC] hover:bg-[#334EAC] text-white font-extrabold text-sm transition-all shadow-md focus:outline-none">
                    <span>&larr; Kembali ke Beranda</span>
                </a>
            </div>

        </div>

    </main>

    <x-footer />
</x-site-layout>
