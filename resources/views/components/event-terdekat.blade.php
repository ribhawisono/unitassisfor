@php
    $eventsPath = base_path('data/events.json');
    $allEvents = file_exists($eventsPath) ? json_decode(file_get_contents($eventsPath), true) : [];

    $latest = collect($allEvents)
        ->filter(fn ($e) => !empty($e['date']) && !empty($e['slug']))
        ->sortByDesc('date')
        ->take(3)
        ->values();

    $featured   = $latest->first();
    $sideEvents = $latest->slice(1)->values();

    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    $img = fn ($src) => \Illuminate\Support\Str::startsWith($src, 'http') ? $src : asset($src);

    $tgl = function ($e) use ($bulan) {
        $d = \Carbon\Carbon::parse($e['date']);
        return [
            'day'   => $d->format('d'),
            'month' => $bulan[(int) $d->format('n') - 1],
            'label' => $e['date_label'] ?? $e['date'],
        ];
    };
@endphp

@if($featured)
<section class="w-full max-w-[1440px] px-6 lg:px-12 py-16 mx-auto" aria-labelledby="event-terbaru-title">

    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8 md:mb-10">
        <h2 id="event-terbaru-title" class="text-2xl sm:text-3xl md:text-4xl font-black text-slate-900">
            Event & Kegiatan Terbaru
        </h2>
        <a href="{{ url('/events') }}"
           class="inline-flex items-center gap-2 text-sm font-semibold text-[#334EAC] hover:text-[#072B63] transition-colors w-fit">
            <span>Lihat semua event</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-stretch">

        {{-- Kartu utama --}}
        @php $f = $tgl($featured); @endphp
        <a href="{{ url('/events/' . $featured['slug']) }}"
           class="group relative overflow-hidden lg:col-span-7 rounded-xl bg-white border border-slate-200 shadow-sm flex flex-col transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC]">
            <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>

            @if(!empty($featured['cover_image']))
            <div class="relative z-10 w-full aspect-video max-h-72 overflow-hidden bg-[#072B63]">
                <img src="{{ $img($featured['cover_image']) }}"
                     alt="{{ $featured['title'] }}"
                     class="w-full h-full object-cover object-center transition-transform duration-500 group-hover:scale-105">
            </div>
            @endif

            <div class="relative z-10 p-6 sm:p-8 flex-1 flex flex-col">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-3">
                        <div class="flex flex-col items-center justify-center min-w-[50px] px-2.5 py-1.5 rounded-lg bg-slate-50 text-[#072B63]">
                            <span class="text-xl sm:text-2xl font-black leading-none">{{ $f['day'] }}</span>
                            <span class="text-xs font-semibold mt-0.5 leading-none">{{ $f['month'] }}</span>
                        </div>
                        <span class="text-xs sm:text-sm font-semibold text-slate-600">{{ $f['label'] }}</span>
                    </div>
                    <span class="text-sm font-semibold text-[#334EAC]">{{ $featured['category'] ?? 'Kegiatan' }}</span>
                </div>

                <h3 class="text-xl sm:text-2xl font-black text-slate-900 leading-snug transition-colors group-hover:text-[#334EAC]">
                    {{ $featured['title'] }}
                </h3>

                <p class="mt-3 text-sm text-slate-600 leading-relaxed line-clamp-3">
                    {{ $featured['excerpt'] ?? $featured['description'] ?? '' }}
                </p>

                <span class="mt-auto pt-6 inline-flex items-center gap-2 text-sm font-semibold text-[#334EAC]">
                    Detail & Daftar
                    <span class="inline-block transition-transform duration-300 group-hover:translate-x-1.5" aria-hidden="true">&rarr;</span>
                </span>
            </div>
        </a>

        {{-- Kartu samping --}}
        <div class="lg:col-span-5 flex flex-col gap-6">
            @foreach($sideEvents as $side)
                @php $s = $tgl($side); @endphp
                <a href="{{ url('/events/' . $side['slug']) }}"
                   class="group relative overflow-hidden flex-1 p-6 rounded-xl bg-white border border-slate-200 shadow-sm flex flex-col transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC]">
                    <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>

                    <div class="relative z-10 flex items-center justify-between gap-3 mb-3">
                        <div class="flex items-center gap-3">
                            <div class="flex flex-col items-center justify-center min-w-[44px] px-2 py-1 rounded-lg bg-slate-50 text-[#072B63]">
                                <span class="text-lg font-black leading-none">{{ $s['day'] }}</span>
                                <span class="text-xs font-semibold mt-0.5 leading-none">{{ $s['month'] }}</span>
                            </div>
                            <span class="text-xs font-semibold text-slate-600">{{ $s['label'] }}</span>
                        </div>
                        <span class="text-sm font-semibold text-[#334EAC]">{{ $side['category'] ?? 'Event' }}</span>
                    </div>

                    <h3 class="relative z-10 text-base sm:text-lg font-bold text-slate-900 leading-snug line-clamp-2 transition-colors group-hover:text-[#334EAC]">
                        {{ $side['title'] }}
                    </h3>

                    <p class="relative z-10 mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed line-clamp-2">
                        {{ $side['excerpt'] ?? $side['description'] ?? '' }}
                    </p>

                    <span class="relative z-10 mt-auto pt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-[#334EAC]">
                        Detail & Daftar
                        <span class="inline-block transition-transform duration-300 group-hover:translate-x-1.5" aria-hidden="true">&rarr;</span>
                    </span>
                </a>
            @endforeach
        </div>

    </div>
</section>
@endif