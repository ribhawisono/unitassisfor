<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <title>{{ $title }} - Unitas Sistem Informasi</title>
    </x-slot:head>


    <x-navbar />

    <main class="flex-1 flex items-center justify-center py-20 px-6 max-w-7xl mx-auto w-full">
        
        <div class="bg-white rounded-2xl p-8 md:p-16 border border-slate-200 shadow-xs text-center space-y-8 max-w-2xl mx-auto">
            
            <svg aria-hidden="true" class="mx-auto h-6 w-6 text-[#334EAC]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                @if ($icon === 'vote')
                    <path d="m9 12 2 2 4-4M4 13l-2 7h20l-2-7M7 3h10v13H7z"/>
                @elseif ($icon === 'users')
                    <circle cx="9" cy="7" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M17 3a4 4 0 0 1 0 8m2 4a6 6 0 0 1 3 6"/>
                @else
                    <path d="M3 7h18l-1 14H4L3 7Zm5 0V6a4 4 0 0 1 8 0v1"/>
                @endif
            </svg>
            <!-- Title & Subtitle (Clean Tanpa Badge Sampingan) -->
            <div class="space-y-3">
                <h1 class="text-3xl md:text-5xl font-black text-slate-900 tracking-tight">
                    {{ $title }}
                </h1>
                <p class="text-slate-500 text-sm md:text-base font-medium leading-relaxed">
                    {{ $subtitle }}
                </p>
            </div>

            @if($status)
            <p class="rounded-xl border border-[#334EAC]/15 bg-[#334EAC]/5 px-4 py-3 text-sm font-bold text-[#334EAC]">
                {{ $status }}
            </p>
            @endif

            <div class="flex flex-wrap justify-center gap-3">
                <a href="{{ ($destination ?? route($actionRoute)) }}" class="rounded-xl bg-[#334EAC] px-5 py-3 text-sm font-bold text-white focus-visible:ring-2 focus-visible:ring-[#334EAC] focus-visible:ring-offset-2">{{ $actionLabel }}</a>
                <a href="{{ route('events.index') }}" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-[#334EAC] focus-visible:ring-2 focus-visible:ring-[#334EAC]">Lihat kegiatan</a>
            </div>

        </div>

    </main>

    <x-footer />
</x-site-layout>
