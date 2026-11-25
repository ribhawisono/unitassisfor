@props([
    'data' => null,
])

@php
    if (!$data) {
        $jsonPath = base_path('data/unitas.json');
        $jsonData = file_exists($jsonPath) ? json_decode(file_get_contents($jsonPath), true) : [];
    } else {
        $jsonData = $data;
    }

    $items = collect($jsonData['quick_access'] ?? [])->keyBy('url');
    $quickAccess = collect([
        $items->pull('/informasi/akademis#jadwal'),
        $items->pull('/informasi/akademis'),
        ['title' => 'Agenda Unitas', 'description' => 'Jadwal dan dokumentasi kegiatan mahasiswa.', 'url' => '/events', 'icon' => 'calendar'],
    ])->filter()->map(function ($item) {
        if ($item['url'] === '/informasi/akademis') {
            $item['title'] = 'Informasi Akademis';
        }

        return $item;
    })->concat($items->values());
@endphp

@if($quickAccess->isNotEmpty())
<section class="w-full max-w-[1440px] px-6 lg:px-12 py-8 md:py-12 mx-auto" aria-label="Akses Cepat Informasi">
    <h2 class="mb-4 text-xl font-extrabold text-slate-900">Informasi Mahasiswa</h2>
    <div class="flex overflow-x-auto pb-4 md:grid md:grid-cols-3 xl:grid-cols-6 gap-4 scrollbar-hide snap-x snap-mandatory">
        @foreach($quickAccess as $item)
            <a href="{{ url($item['url']) }}"
               class="group relative overflow-hidden snap-start shrink-0 w-[240px] md:w-auto p-6 rounded-xl bg-white border border-slate-200 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC] flex flex-col justify-between focus:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>
                <div class="relative z-10">
                    {{-- Single Functional Icon --}}
                    <div class="text-[#334EAC] mb-3">
                        @if(($item['icon'] ?? '') === 'book')
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                        @elseif(($item['icon'] ?? '') === 'calendar')
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                        @elseif(($item['icon'] ?? '') === 'tag')
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.386l3.435-2.022a2.25 2.25 0 0 0 .736-.736l2.022-3.435c.486-.827.313-1.908-.386-2.607L12.16 3.659A2.25 2.25 0 0 0 10.568 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                            </svg>
                        @elseif(($item['icon'] ?? '') === 'map-pin')
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                            </svg>
                        @else
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z" />
                            </svg>
                        @endif
                    </div>

                    {{-- Title --}}
                    <h3 class="text-sm font-semibold text-slate-900 leading-snug transition-colors group-hover:text-[#334EAC]">
                        {{ $item['title'] }}
                    </h3>

                    {{-- One-line Description --}}
                    <p class="text-xs text-slate-600 mt-1 line-clamp-1">
                        {{ $item['description'] }}
                    </p>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif
