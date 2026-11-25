@props([
    'infoCorner' => collect(),
])

@if($infoCorner && $infoCorner->isNotEmpty())
<section class="relative w-full max-w-[1440px] px-6 lg:px-12 py-16 mx-auto overflow-hidden" aria-labelledby="info-corner-title"
         x-data="{
            openModal: false,
            activeInfo: null,
            openDetail(item) {
                this.activeInfo = item;
                this.openModal = true;
                document.body.classList.add('overflow-hidden');
            },
            closeDetail() {
                this.openModal = false;
                this.activeInfo = null;
                document.body.classList.remove('overflow-hidden');
            }
         }"
         @keydown.escape.window="closeDetail()">

    {{-- Header Section --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 md:mb-10 gap-4">
        <div>
            <p class="text-sm font-semibold text-[#334EAC] mb-2">
                Pengumuman Terkini
            </p>
            <h2 id="info-corner-title" class="text-2xl sm:text-3xl md:text-4xl font-black text-slate-900">
                Pojok Informasi Mahasiswa
            </h2>
        </div>
        <p class="text-xs sm:text-sm font-medium text-slate-600 max-w-md leading-relaxed md:text-right">
            Akses cepat pengumuman resmi perkuliahan, jadwal praktikum, dan panduan akademik terbaru.
        </p>
    </div>

    {{-- Cards Grid (3 cards) --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
        @foreach($infoCorner as $item)
            @php
                $itemPayload = [
                    'id' => $item->id,
                    'title' => $item->title,
                    'category' => $item->category,
                    'excerpt' => $item->excerpt,
                    'content' => $item->content,
                    'image' => $item->image_path ? asset('storage/' . $item->image_path) : null,
                    'date' => $item->created_at ? $item->created_at->format('d M Y') : null,
                ];
                $day = $item->created_at ? $item->created_at->format('d') : '--';
                $month = $item->created_at ? $item->created_at->format('M') : 'Info';
            @endphp

            <article class="rounded-xl p-6 bg-white shadow-sm flex flex-col justify-between cursor-pointer"
                     @click="openDetail({{ Illuminate\Support\Js::from($itemPayload) }})">

                <div class="space-y-4">
                    {{-- Date Block & Category Text --}}
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            {{-- Date Block (large day, small month) --}}
                            <div class="flex flex-col items-center justify-center min-w-[48px] px-2.5 py-1.5 rounded-lg bg-slate-50 text-[#072B63]">
                                <span class="text-xl sm:text-2xl font-black leading-none">{{ $day }}</span>
                                <span class="text-xs font-semibold mt-0.5 leading-none">{{ $month }}</span>
                            </div>

                            {{-- Plain Category Text --}}
                            <span class="text-sm font-semibold text-[#334EAC]">
                                {{ $item->category ?? 'Akademik' }}
                            </span>
                        </div>
                    </div>

                    {{-- Title --}}
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug line-clamp-2">
                        {{ $item->title }}
                    </h3>

                    {{-- Excerpt --}}
                    <p class="text-slate-600 text-xs sm:text-sm leading-relaxed line-clamp-2 font-normal">
                        {{ $item->excerpt }}
                    </p>
                </div>

                {{-- Card Footer --}}
                <div class="pt-4 mt-5 flex items-center justify-between">
                    <span class="text-xs text-slate-600 font-medium">
                        Klik untuk membaca
                    </span>

                    <div class="inline-flex items-center gap-1.5 text-xs font-bold text-[#334EAC]">
                        <span>Detail</span>
                        <span>&rarr;</span>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Detail Modal --}}
    <div x-show="openModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-slate-900">

        <div @click.outside="closeDetail()"
             class="relative w-full max-w-2xl max-h-[85vh] overflow-y-auto rounded-2xl bg-white text-slate-900 shadow-lg p-6 sm:p-8 space-y-6">

            {{-- Close Button --}}
            <button type="button"
                    @click="closeDetail()"
                    class="absolute top-6 right-6 w-8 h-8 rounded-lg bg-slate-50 text-slate-600 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer font-bold text-lg"
                    aria-label="Tutup Detail">
                &times;
            </button>

            {{-- Header Modal --}}
            <div class="space-y-2 pr-8">
                <p class="text-sm font-semibold text-[#334EAC]" x-text="activeInfo?.category"></p>
                <h3 class="text-xl sm:text-2xl font-black text-slate-900 leading-snug" x-text="activeInfo?.title"></h3>
                <p class="text-xs font-semibold text-slate-600" x-text="activeInfo?.date ? 'Dipublikasikan pada ' + activeInfo.date : ''"></p>
            </div>

            {{-- Image attachment if present --}}
            <template x-if="activeInfo?.image">
                <div class="rounded-xl overflow-hidden bg-slate-50 max-h-80 flex items-center justify-center">
                    <img loading="lazy" decoding="async" :src="activeInfo.image" :alt="activeInfo.title" class="w-full h-auto max-h-80 object-cover">
                </div>
            </template>

            {{-- Content Section --}}
            <div class="space-y-4 text-slate-900 text-xs sm:text-sm leading-relaxed">
                <div class="p-4 rounded-xl bg-slate-50 text-slate-600 font-semibold leading-relaxed"
                     x-text="activeInfo?.excerpt">
                </div>

                <div class="whitespace-pre-line font-normal text-slate-900 space-y-3 pt-2"
                     x-text="activeInfo?.content ? activeInfo.content : 'Tidak ada penjelasan tambahan untuk informasi ini.'">
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="pt-4 flex justify-end">
                <button type="button"
                        @click="closeDetail()"
                        class="px-6 py-2.5 rounded-lg bg-[#072B63] hover:bg-[#334EAC] text-white text-xs font-bold transition-colors cursor-pointer">
                    Tutup Informasi
                </button>
            </div>
        </div>
    </div>
</section>
@endif
