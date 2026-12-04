@php
$periods = $structure['periods'];
$defaultPeriod = $selectedPeriod?->slug ?? '';

$divisionalCovers = collect($structure['data'])->map(fn($data) => collect($data['divisions'])->pluck('banner', 'id')->all())->all();
$allStructureData = $structure['data'];
@endphp

<!-- WRAPPER UTAMA -->
<div class="max-md:bg-slate-50 relative isolate w-full max-w-full min-w-0 min-h-screen bg-slate-950 text-slate-800"
    id="struktur"
    x-data="divisionNavigation({
        selectedPeriod: @js($defaultPeriod),
        activeDiv: @js($structure['data'][$defaultPeriod]['divisions'][0]['id'] ?? ''),
        covers: @js($divisionalCovers)
     })"
    x-init="$watch('selectedPeriod', value => { activeDiv = 'koordinator'; })">

    <!-- LAYER FIXED BACKGROUND FULL 16:9 (KHUSUS DESKTOP) -->
    <div x-show="selectedPeriod !== '2024-2025'" class="hidden md:block fixed inset-0 z-0 pointer-events-none overflow-hidden" x-cloak>
        <template x-for="entry in Object.entries(covers).flatMap(([period, divisions]) => Object.entries(divisions).map(([division, url]) => ({ period, division, url })))"
                  :key="entry.period + '-' + entry.division">
                <div :class="{ 'division-photo-fade': divisionSwitch }"
                    x-show="selectedPeriod === entry.period && activeDiv === entry.division"
                    x-transition:enter="transition opacity duration-500 ease-out"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition opacity duration-300 ease-in"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="absolute inset-0 w-full h-full">
                    <img loading="lazy" decoding="async" :src="entry.url" alt="" class="w-full h-full object-cover object-center opacity-90">
                </div>
        </template>
        <div class="absolute inset-0 bg-slate-950/20 backdrop-blur-[1px]"></div>
    </div>

    <!-- CONTENT LAYER (ULTRA-CLEAR GLASSMORPHISM) -->
    <div class="relative z-10 w-full min-w-0 max-w-7xl mx-auto px-4 md:px-8 py-12 md:py-16 space-y-10 md:space-y-12">

        {{-- Header Section & Dropdown Periode --}}
        <div class="text-center max-w-3xl mx-auto space-y-4 pt-4">
            <h1 class="max-md:text-slate-900 max-md:drop-shadow-none text-3xl md:text-5xl font-extrabold text-white tracking-tight drop-shadow-lg">
                Struktural Organisasi Unitas SI
            </h1>
            <p class="max-md:text-slate-600 max-md:drop-shadow-none text-white text-sm md:text-base font-semibold max-w-xl mx-auto drop-shadow-md">
                Mengenal jajaran pengurus, pembagian divisi, dan tugas pokok pengurus Unitas Sistem Informasi Universitas Indraprasta PGRI.
            </p>

            @if($selectedPeriod?->cabinet_name)<p class="max-md:text-slate-900 text-xl font-bold text-white">{{ $selectedPeriod->cabinet_name }}</p>@endif
            @if($selectedPeriod && !$selectedPeriod->is_active)<span class="max-md:text-slate-700 max-md:bg-white max-md:border-slate-200 inline-block rounded-full border border-white/30 bg-white/10 px-3 py-1 text-xs text-white">Arsip Demisioner</span>@endif
            @if(empty($periods))
                <p>Belum ada periode kepengurusan yang dipublikasikan.</p>
            @endif
            @if(count($periods) > 1)
            <div class="relative z-40 inline-block max-w-full" x-data="{ periodOpen: false }"
                @click.outside="periodOpen = false"
                @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) periodOpen = false"
                @keydown.escape.window="if (periodOpen) { periodOpen = false; $refs.trigger.focus() }"
                x-effect="if (periodOpen) $nextTick(() => $refs.options.querySelector('[aria-selected=true]')?.focus({ preventScroll: true }))">
                <button type="button" x-ref="trigger" @click="periodOpen = !periodOpen" @keydown.down.prevent="periodOpen = true"
                    :aria-expanded="periodOpen.toString()" aria-haspopup="listbox" aria-controls="structure-period-options"
                    aria-label="Pilih Periode" aria-describedby="structure-current-period"
                    class="inline-flex max-w-full items-center justify-center gap-2.5 rounded-full border px-5 py-2.5 text-xs sm:text-sm transition-all duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#334EAC] max-md:bg-white max-md:border-slate-200 max-md:text-slate-800 max-md:shadow-sm max-md:hover:border-[#334EAC] md:bg-white/10 md:backdrop-blur-md md:border-white/20 md:text-white md:hover:bg-white/15 md:hover:border-white/35">
                    <span class="font-bold tracking-wider">PERIODE:</span>
                    <span id="structure-current-period" class="min-w-0 break-words font-semibold">{{ $selectedPeriod->label }} ({{ $selectedPeriod->is_active ? 'Aktif' : 'Demisioner' }})</span>
                    <svg aria-hidden="true" class="size-4 shrink-0 transition-transform duration-200" :class="periodOpen ? 'rotate-180' : ''"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="structure-period-options" x-ref="options" role="listbox" aria-label="Periode kepengurusan"
                    x-cloak x-show="periodOpen"
                    x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-1"
                    @keydown.down.prevent="($event.target.nextElementSibling || $el.firstElementChild).focus()"
                    @keydown.up.prevent="($event.target.previousElementSibling || $el.lastElementChild).focus()"
                    @keydown.home.prevent="$el.firstElementChild.focus()" @keydown.end.prevent="$el.lastElementChild.focus()"
                    @keydown.space.prevent="$event.target.click()"
                    class="absolute left-1/2 top-full z-40 mt-2 w-max min-w-[240px] max-w-[calc(100vw-2rem)] max-h-[50dvh] -translate-x-1/2 overflow-y-auto rounded-2xl border p-1.5 shadow-2xl max-md:bg-white max-md:border-slate-200 md:bg-slate-900/95 md:backdrop-blur-xl md:border-white/15">
                    @foreach($periods as $p)
                        <a href="{{ url('/about/struktural').'?periode='.urlencode($p['id']) }}" role="option" tabindex="-1"
                            aria-selected="{{ $p['id'] === $selectedPeriod->slug ? 'true' : 'false' }}"
                            class="flex w-full items-center justify-between gap-3 rounded-xl px-3.5 py-2 text-left text-xs sm:text-sm transition-colors focus-visible:outline-none focus-visible:underline {{ $p['id'] === $selectedPeriod->slug ? 'bg-[#334EAC] text-white font-semibold' : 'font-medium max-md:text-slate-700 max-md:hover:bg-slate-100 md:text-slate-200 md:hover:bg-white/10' }}">
                            <span>{{ $p['label'] }} ({{ $p['active'] ? 'Aktif' : 'Demisioner' }})</span>
                            @if($p['id'] === $selectedPeriod->slug)
                                <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-current"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- ========================================== --}}
        {{-- KONDISI A: LOGIC LAYOUT PERIODE 2024-2025 --}}
        {{-- ========================================== --}}
        <div x-show="selectedPeriod === '2024-2025'" class="space-y-12" x-cloak>
            @php
            $data24 = $allStructureData['2024-2025'] ?? ['divisions'=>[], 'members'=>[]];
            @endphp

            <div class="no-scrollbar flex max-w-full gap-2 overflow-x-auto px-1 py-2 mt-6 md:mt-0 mb-8 md:mb-12 md:items-center md:justify-center md:gap-3 md:flex-wrap">
                @foreach($data24['divisions'] as $div)
                <button
                    type="button"
                    @click="activeDiv = @js($div['id'])"
                    :aria-pressed="activeDiv === @js($div['id']) ? 'true' : 'false'"
                    :class="activeDiv === @js($div['id'])
                            ? 'bg-[#334EAC] text-white font-bold shadow-lg shadow-[#334EAC]/30 border-[#334EAC]'
                            : 'max-md:bg-white max-md:text-slate-700 max-md:border-slate-200 max-md:hover:bg-blue-50/50 max-md:backdrop-blur-none bg-white/20 text-white border-white/40 hover:border-[#334EAC] hover:bg-white/30 backdrop-blur-xl'"
                    class="shrink-0 whitespace-nowrap focus-visible:ring-2 focus-visible:ring-[#334EAC] px-3 sm:px-4 md:px-6 py-2.5 rounded-full text-xs md:text-sm transition-all duration-300 uppercase tracking-wider cursor-pointer border font-semibold drop-shadow-sm text-center">
                    {{ $div['name'] }}
                </button>
                @endforeach
            </div>

            @foreach($data24['divisions'] as $div)
            <div x-show="activeDiv === @js($div['id'])" class="space-y-12" x-cloak>
                <div class="flex justify-center flex-wrap gap-8 items-start">
                    @foreach($data24['members'] as $m)
                    @if($m['division'] === $div['id'])
                    <div class="max-md:bg-white max-md:backdrop-blur-none max-md:shadow-md group bg-slate-900/40 backdrop-blur-2xl rounded-2xl p-6 border {{ $m['role'] === 'Koordinator' ? 'border-[#334EAC] ring-4 ring-[#334EAC]/30 max-md:ring-[#334EAC]/15' : 'border-white/40 max-md:border-slate-200' }} shadow-2xl hover:border-[#334EAC] transition-all duration-300 transform hover:-translate-y-2 relative overflow-hidden w-full sm:w-[calc(50%-16px)] lg:w-[calc(33.333%-22px)] max-w-sm">
                        <div class="absolute top-0 inset-x-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20"></div>

                        <div class="relative w-full h-72 rounded-xl overflow-hidden mb-5 bg-slate-900/40 border border-white/30 z-10">
                            @if(!empty($m['photo_primary']))
                            <img loading="lazy" decoding="async" src="{{ $m['photo_primary'] }}" alt="{{ $m['name'] }}" class="absolute inset-0 w-full h-full object-cover">
                            @else
                            <svg class="w-24 h-24 fill-current text-slate-300 mx-auto my-auto mt-16" viewBox="0 0 24 24">
                                <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" />
                            </svg>
                            @endif
                        </div>

                        <div class="text-center space-y-1 relative z-10">
                            <span class="max-md:text-[#334EAC] max-md:drop-shadow-none text-[11px] font-bold text-white uppercase tracking-wider block drop-shadow-sm">{{ $m['role'] }}</span>
                            <h3 class="max-md:text-slate-900 max-md:drop-shadow-none text-lg font-extrabold text-white group-hover:text-[#334EAC] transition-colors drop-shadow-sm">{{ $m['name'] }}</h3>
                        </div>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>

        {{-- ======================================================== --}}
        {{-- KONDISI B: LOGIC LAYOUT PERIODE 2025-2026 & 2026-2027 --}}
        {{-- ======================================================== --}}
        <div x-show="selectedPeriod !== '2024-2025'" class="space-y-10 md:space-y-12" x-cloak>
            @foreach(array_diff(array_keys($allStructureData), ['2024-2025']) as $pKey)
            <div x-show="selectedPeriod === @js((string) $pKey)" class="space-y-10 md:space-y-12" x-cloak>
                @php
                $divs = $allStructureData[$pKey]['divisions'] ?? [];
                $members = $allStructureData[$pKey]['members'] ?? [];
                @endphp

                {{-- Filter Tab Divisi --}}
                <div class="no-scrollbar relative flex max-w-full gap-2 overflow-x-auto px-1 py-2 mt-6 md:mt-0 mb-6 md:mb-12 md:items-center md:justify-center md:gap-3 md:flex-wrap">
                    <span x-ref="divisionAnchor" aria-hidden="true" class="pointer-events-none absolute top-0 h-px w-px"></span>
                    @foreach($divs as $div)
                    <button
                        type="button"
                        @click="selectDivision(@js($div['id']), $el)"
                        :aria-pressed="activeDiv === @js($div['id']) ? 'true' : 'false'"
                        :class="activeDiv === @js($div['id'])
                                    ? 'bg-[#334EAC] text-white font-bold shadow-lg shadow-[#334EAC]/30 border-[#334EAC]'
                                    : 'max-md:bg-white max-md:text-slate-700 max-md:border-slate-200 max-md:hover:bg-blue-50/50 max-md:backdrop-blur-none bg-white/20 text-white border-white/40 hover:border-[#334EAC] hover:bg-white/30 backdrop-blur-xl'"
                        class="shrink-0 whitespace-nowrap focus-visible:ring-2 focus-visible:ring-[#334EAC] px-3 sm:px-4 md:px-6 py-2.5 rounded-full text-xs md:text-sm transition-all duration-300 uppercase tracking-wider cursor-pointer border font-semibold drop-shadow-sm text-center">
                        {{ $div['name'] }}
                    </button>
                    @endforeach
                </div>

                {{-- Looping Divisi --}}
                @foreach($divs as $div)
                @php
                    $showMandate = in_array($div['id'], \App\Models\Division::MANDATE_SLUGS, true)
                        && filled($div['full_name']) && count($div['tupoksi']) > 0;
                @endphp
                <div x-show="activeDiv === @js($div['id'])" class="space-y-8 md:space-y-12" x-cloak>

                    {{-- HEADER BANNER CARD KHUSUS MOBILE (TEKS FULL LENGKAP DI CENTER-BOTTOM OVERLAY) --}}
                    <template x-if="covers[selectedPeriod] && covers[selectedPeriod][@js($div['id'])]">
                        <div class="max-md:border-slate-200 max-md:shadow-md block md:hidden relative w-full aspect-video rounded-2xl overflow-hidden border border-white/30 shadow-2xl bg-slate-900 group mb-4">
                            <img loading="lazy" decoding="async" :src="covers[selectedPeriod][@js($div['id'])]"
                                alt="Banner Divisi {{ $div['name'] }}"
                                class="w-full h-full object-cover object-center">

                            @if($div['id'] === 'koordinator')
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent"></div>
                            @endif
                            <!-- Teks Nama Lengkap Divisi di Center-Bottom -->
                            @unless($showMandate)
                            <div class="absolute bottom-3 inset-x-4 text-center">
                                <h4 class="text-sm font-extrabold text-white tracking-wide drop-shadow-md">
                                    {{ $div['name'] }}
                                </h4>
                            </div>
                            @endunless
                        </div>
                    </template>

                    @if($div['id'] === 'koordinator')

                    {{-- Koordinator Utama --}}
                    <div class="flex justify-center">
                        @foreach($members as $m)
                        @if($m['division'] === 'koordinator' && $m['role'] === 'Koordinator')
                        <div class="max-md:bg-white max-md:backdrop-blur-none max-md:ring-[#334EAC]/15 max-md:shadow-lg group bg-slate-900/40 backdrop-blur-2xl rounded-2xl p-6 border border-[#334EAC] ring-4 ring-[#334EAC]/20 shadow-2xl hover:border-[#334EAC] transition-all duration-300 transform hover:-translate-y-2 relative overflow-hidden w-full max-w-sm">

                            <div class="absolute top-0 inset-x-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20"></div>

                            <div class="relative w-full h-72 rounded-xl overflow-hidden mb-5 bg-slate-900/40 border border-white/30 z-10"
                                x-data="{ 
                                                        isFormal: true, 
                                                        timer: null,
                                                        startHover() {
                                                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                                            this.isFormal = false;
                                                            this.timer = setInterval(() => { this.isFormal = !this.isFormal; }, 1500);
                                                        },
                                                        endHover() {
                                                            clearInterval(this.timer);
                                                            this.isFormal = true;
                                                        }
                                                    }"
                                @mouseenter="startHover()" @mouseleave="endHover()">

                                <img loading="lazy" decoding="async" src="{{ $m['photo_primary'] }}" alt="{{ $m['name'] }}"
                                    :class="isFormal ? 'opacity-100 scale-100' : 'opacity-0 scale-110'"
                                    class="absolute inset-0 w-full h-full object-cover transition-all duration-700 ease-in-out"
                                    onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">

                                <img loading="lazy" decoding="async" src="{{ $m['photo_secondary'] }}" alt="{{ $m['name'] }} Pose"
                                    :class="!isFormal ? 'opacity-100 scale-100' : 'opacity-0 scale-95'"
                                    class="absolute inset-0 w-full h-full object-cover transition-all duration-700 ease-in-out"
                                    onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                            </div>

                            <div class="text-center space-y-1 relative z-10">
                                <span class="max-md:text-[#334EAC] max-md:drop-shadow-none text-[11px] font-bold text-white uppercase tracking-wider block drop-shadow-sm">{{ $m['role'] }}</span>
                                <h3 class="max-md:text-slate-900 max-md:drop-shadow-none text-lg font-extrabold text-white group-hover:text-[#334EAC] transition-colors drop-shadow-sm">{{ $m['name'] }}</h3>
                            </div>

                            {{-- TUPOKSI INDIVIDU KOORDINATOR --}}
                            @if(!empty($m['tupoksi']))
                            <div class="max-md:border-slate-200 mt-4 pt-4 border-t border-white/20 text-left relative z-10">
                                <span class="text-[10px] font-bold text-[#334EAC] uppercase tracking-wider block mb-2 drop-shadow-sm">Detail Tugas:</span>
                                <ul class="max-md:text-slate-700 max-md:drop-shadow-none text-xs text-white space-y-1.5 list-disc pl-4 font-semibold leading-relaxed drop-shadow-sm">
                                    @foreach($m['tupoksi'] as $tup)
                                    <li>{{ $tup }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif
                        </div>
                        @endif
                        @endforeach
                    </div>

                    {{-- Jajaran BPH --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 {{ $pKey === '2025-2026' ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} gap-6 items-start">
                        @foreach($members as $m)
                        @if($m['division'] === 'koordinator' && $m['role'] !== 'Koordinator')
                        <div class="max-md:bg-white max-md:backdrop-blur-none max-md:border-slate-200 max-md:shadow-md group bg-slate-900/40 backdrop-blur-2xl rounded-2xl p-6 border border-white/30 shadow-2xl hover:border-[#334EAC] transition-all duration-300 transform hover:-translate-y-2 relative overflow-hidden">

                            <div class="absolute top-0 inset-x-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20"></div>

                            <div class="relative w-full h-64 rounded-xl overflow-hidden mb-5 bg-slate-900/40 border border-white/30 z-10"
                                x-data="{ 
                                                        isFormal: true, 
                                                        timer: null,
                                                        startHover() {
                                                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                                            this.isFormal = false;
                                                            this.timer = setInterval(() => { this.isFormal = !this.isFormal; }, 1500);
                                                        },
                                                        endHover() {
                                                            clearInterval(this.timer);
                                                            this.isFormal = true;
                                                        }
                                                    }"
                                @mouseenter="startHover()" @mouseleave="endHover()">

                                <img loading="lazy" decoding="async" src="{{ $m['photo_primary'] }}" alt="{{ $m['name'] }}"
                                    :class="isFormal ? 'opacity-100 scale-100' : 'opacity-0 scale-110'"
                                    class="absolute inset-0 w-full h-full object-cover transition-all duration-700 ease-in-out"
                                    onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">

                                <img loading="lazy" decoding="async" src="{{ $m['photo_secondary'] }}" alt="{{ $m['name'] }} Pose"
                                    :class="!isFormal ? 'opacity-100 scale-100' : 'opacity-0 scale-95'"
                                    class="absolute inset-0 w-full h-full object-cover transition-all duration-700 ease-in-out"
                                    onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                            </div>

                            <div class="text-center space-y-1 relative z-10">
                                <span class="max-md:text-[#334EAC] max-md:drop-shadow-none text-[11px] font-bold text-white uppercase tracking-wider block drop-shadow-sm">{{ $m['role'] }}</span>
                                <h3 class="max-md:text-slate-900 max-md:drop-shadow-none text-base font-extrabold text-white group-hover:text-[#334EAC] transition-colors drop-shadow-sm">{{ $m['name'] }}</h3>
                            </div>

                            {{-- TUPOKSI INDIVIDU BPH --}}
                            @if(!empty($m['tupoksi']))
                            <div class="max-md:border-slate-200 mt-4 pt-4 border-t border-white/20 text-left relative z-10">
                                <span class="text-[10px] font-bold text-[#334EAC] uppercase tracking-wider block mb-2 drop-shadow-sm">Detail Tugas:</span>
                                <ul class="max-md:text-slate-700 max-md:drop-shadow-none text-xs text-white space-y-1.5 list-disc pl-4 font-semibold leading-relaxed drop-shadow-sm">
                                    @foreach($m['tupoksi'] as $tup)
                                    <li>{{ $tup }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif
                        </div>
                        @endif
                        @endforeach
                    </div>

                    @else

                    {{-- Divisi Standar --}}
                    @php
                    $kadiv = collect($members)->first(fn($m) => $m['division'] === $div['id'] && (stripos($m['role'], 'Kepala') !== false || stripos($m['role'], 'Kadiv') !== false));
                    if(!$kadiv) {
                    $kadiv = collect($members)->first(fn($m) => $m['division'] === $div['id']);
                    }
                    @endphp

                    @if($showMandate)
                    <div class="flex min-w-0 flex-col gap-8 md:gap-12" :class="{ 'division-mandate-enter': divisionSwitch }">
                        <section class="max-md:bg-transparent max-md:border-slate-200 order-first mx-auto w-full max-w-4xl border-t border-white/10 bg-slate-950/90 px-4 py-6 lg:order-last">
                            <h2 class="max-md:text-slate-900 text-lg md:text-xl font-extrabold tracking-tight text-white">{{ $div['full_name'] }}</h2>
                            <ol type="a" class="max-md:text-slate-700 mt-3 list-[lower-alpha] pl-5 grid grid-cols-1 lg:grid-cols-2 gap-x-8 gap-y-2.5 text-sm md:text-[15px] leading-relaxed text-slate-200 text-left">
                                @foreach($div['tupoksi'] as $duty)
                                    <li class="min-w-0 break-words">{{ $duty }}</li>
                                @endforeach
                            </ol>
                        </section>
                    @endif
                    @if($kadiv)
                    <div class="flex justify-center">
                        <div class="max-md:bg-white max-md:backdrop-blur-none max-md:ring-[#334EAC]/15 max-md:shadow-lg group bg-slate-900/40 backdrop-blur-2xl rounded-2xl p-6 border border-[#334EAC] ring-4 ring-[#334EAC]/20 shadow-2xl hover:border-[#334EAC] transition-all duration-300 transform hover:-translate-y-2 relative overflow-hidden w-full max-w-sm">

                            <div class="absolute top-0 inset-x-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20"></div>

                            <div class="relative w-full h-72 rounded-xl overflow-hidden mb-5 bg-slate-900/40 border border-white/30 z-10"
                                x-data="{ 
                                                    isFormal: true, 
                                                    timer: null,
                                                    startHover() {
                                                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                                        this.isFormal = false;
                                                        this.timer = setInterval(() => { this.isFormal = !this.isFormal; }, 1500);
                                                    },
                                                    endHover() {
                                                        clearInterval(this.timer);
                                                        this.isFormal = true;
                                                    }
                                                }"
                                @mouseenter="startHover()" @mouseleave="endHover()">

                                <img loading="lazy" decoding="async" src="{{ $kadiv['photo_primary'] }}" alt="{{ $kadiv['name'] }}"
                                    :class="isFormal ? 'opacity-100 scale-100' : 'opacity-0 scale-110'"
                                    class="absolute inset-0 w-full h-full object-cover transition-all duration-700 ease-in-out"
                                    onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">

                                <img loading="lazy" decoding="async" src="{{ $kadiv['photo_secondary'] }}" alt="{{ $kadiv['name'] }} Pose"
                                    :class="!isFormal ? 'opacity-100 scale-100' : 'opacity-0 scale-95'"
                                    class="absolute inset-0 w-full h-full object-cover transition-all duration-700 ease-in-out"
                                    onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                            </div>

                            <div class="text-center space-y-1 relative z-10">
                                <span class="max-md:text-[#334EAC] max-md:drop-shadow-none text-[11px] font-bold text-white uppercase tracking-wider block drop-shadow-sm">Kepala Divisi</span>
                                <h3 class="max-md:text-slate-900 max-md:drop-shadow-none text-lg font-extrabold text-white group-hover:text-[#334EAC] transition-colors drop-shadow-sm">{{ $kadiv['name'] }}</h3>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($showMandate)</div>@endif

                    {{-- Anggota Divisi --}}
                    <div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8 items-start">
                            @foreach($members as $m)
                            @if($m['division'] === $div['id'] && $m['id'] !== ($kadiv['id'] ?? null))
                            <div class="max-md:bg-white max-md:backdrop-blur-none max-md:border-slate-200 max-md:shadow-md group bg-slate-900/40 backdrop-blur-2xl rounded-2xl p-6 border border-white/30 shadow-2xl hover:border-[#334EAC] transition-all duration-300 transform hover:-translate-y-2 relative overflow-hidden">

                                <div class="absolute top-0 inset-x-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20"></div>

                                <div class="relative w-full h-72 rounded-xl overflow-hidden mb-5 bg-slate-900/40 border border-white/30 z-10"
                                    x-data="{ 
                                                            isFormal: true, 
                                                            timer: null,
                                                            startHover() {
                                                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                                                this.isFormal = false;
                                                                this.timer = setInterval(() => { this.isFormal = !this.isFormal; }, 1500);
                                                            },
                                                            endHover() {
                                                                clearInterval(this.timer);
                                                                this.isFormal = true;
                                                            }
                                                        }"
                                    @mouseenter="startHover()" @mouseleave="endHover()">

                                    <img loading="lazy" decoding="async" src="{{ $m['photo_primary'] }}" alt="{{ $m['name'] }}"
                                        :class="isFormal ? 'opacity-100 scale-100' : 'opacity-0 scale-110'"
                                        class="absolute inset-0 w-full h-full object-cover transition-all duration-700 ease-in-out"
                                        onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">

                                    <img loading="lazy" decoding="async" src="{{ $m['photo_secondary'] }}" alt="{{ $m['name'] }} Pose"
                                        :class="!isFormal ? 'opacity-100 scale-100' : 'opacity-0 scale-95'"
                                        class="absolute inset-0 w-full h-full object-cover transition-all duration-700 ease-in-out"
                                        onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                                </div>

                                <div class="text-center space-y-1 relative z-10">
                                    <span class="max-md:text-[#334EAC] max-md:drop-shadow-none text-[11px] font-bold text-white uppercase tracking-wider block drop-shadow-sm">Anggota Divisi</span>
                                    <h3 class="max-md:text-slate-900 max-md:drop-shadow-none text-lg font-extrabold text-white group-hover:text-[#334EAC] transition-colors drop-shadow-sm">{{ $m['name'] }}</h3>
                                </div>
                            </div>
                            @endif
                            @endforeach
                        </div>
                    </div>

                    @endif

                </div>
                @endforeach

            </div>
            @endforeach

        </div>

    </div>

</div>
