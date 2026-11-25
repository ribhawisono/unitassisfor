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

    $gallery = $jsonData['gallery'] ?? [];

    // Filter only gallery items whose image is NOT from placehold.co, maximum 6 photos
    $validGallery = collect($gallery)->filter(function ($item) {
        $image = $item['image'] ?? '';
        return !empty($image) && !str_contains($image, 'placehold.co');
    })->take(6)->values();
@endphp

@if($validGallery->isNotEmpty())
<section id="gallery-highlight" class="relative w-full max-w-[1440px] px-6 lg:px-12 py-16 mx-auto overflow-hidden" aria-labelledby="gallery-highlight-title">
    {{-- Header Section --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 md:mb-10 gap-4">
        <div>
            <h2 id="gallery-highlight-title" class="text-2xl sm:text-3xl md:text-4xl font-black text-slate-900">
                Galeri Kegiatan
            </h2>
        </div>
        <p class="text-xs sm:text-sm font-medium text-slate-600 max-w-md leading-relaxed md:text-right">
            Potret kebersamaan dan momen seru mahasiswa Sistem Informasi di berbagai agenda kampus.
        </p>
    </div>

    {{-- Grid (2 or 3 columns, max 6 photos) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($validGallery as $item)
            <article class="bg-white rounded-xl shadow-sm overflow-hidden flex flex-col">
                <div class="aspect-[4/3] w-full overflow-hidden bg-slate-100">
                    <img loading="lazy" decoding="async" src="{{ asset($item['image']) }}"
                         alt="{{ $item['title'] }}"
                         class="w-full h-full object-cover object-center">
                </div>
                <div class="p-4">
                    <h3 class="text-slate-900 font-semibold text-sm leading-snug">
                        {{ $item['title'] }}
                    </h3>
                </div>
            </article>
        @endforeach
    </div>

    {{-- View All Button linking to /events --}}
    <div class="mt-10 md:mt-12 text-center">
        <a href="{{ url('/events') }}"
           class="inline-flex items-center gap-2 px-6 py-3 rounded-lg text-sm font-semibold text-white bg-[#072B63] hover:bg-[#334EAC] transition-colors">
            <span>Lihat semua</span>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 8.25 21 12m0 0-3.75 3.75M21 12H3" />
            </svg>
        </a>
    </div>
</section>
@endif
