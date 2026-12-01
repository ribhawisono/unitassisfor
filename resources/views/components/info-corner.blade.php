@props([
    'infoCorner' => collect(),
])

@if($infoCorner && $infoCorner->isNotEmpty())
<section class="relative w-full max-w-[1440px] px-6 lg:px-12 py-16 mx-auto overflow-hidden" aria-labelledby="info-corner-title"
         x-data="{
            activeInfo: null,
            openDetail(item) {
                this.activeInfo = item;
                this.$nextTick(() => this.$refs.detail.showModal());
                document.body.classList.add('overflow-hidden');
            },
            closeDetail() {
                this.$refs.detail.close();
                this.activeInfo = null;
                document.body.classList.remove('overflow-hidden');
            }
         }">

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
                    'content' => \App\Support\ArticleHtml::sanitize($item->content ?? ''),
                    'image' => $item->image_path ? \App\Services\SeoMetadata::image($item->image_path) : null,
                    'date' => $item->created_at ? $item->created_at->format('d M Y') : null,
                ];
                $day = $item->created_at ? $item->created_at->format('d') : '--';
                $month = $item->created_at ? $item->created_at->format('M') : 'Info';
            @endphp

            <article class="relative rounded-xl p-5 sm:p-6 bg-white border border-slate-200 shadow-sm flex flex-col justify-between">

                <div class="space-y-4">
                    <x-card-thumbnail :src="$itemPayload['image']" class="rounded-lg" />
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
                        <button type="button" aria-haspopup="dialog" class="text-left after:absolute after:inset-0 after:rounded-xl focus-visible:after:ring-2 focus-visible:after:ring-[#334EAC]"
                                @click="openDetail({{ Illuminate\Support\Js::from($itemPayload) }})">
                            {{ $item->title }}
                        </button>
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
    <dialog x-ref="detail" @cancel.prevent="closeDetail()" @click.self="closeDetail()" aria-labelledby="info-detail-title"
            class="fixed inset-0 m-auto max-h-[85vh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 text-slate-900 shadow-lg backdrop:bg-slate-900/75 sm:p-8">
        <div class="space-y-6">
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
                <h3 id="info-detail-title" class="text-xl sm:text-2xl font-black text-slate-900 leading-snug" x-text="activeInfo?.title"></h3>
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

                <div class="rich-content text-slate-900 pt-2"
                     x-html="activeInfo?.content ? activeInfo.content : 'Tidak ada penjelasan tambahan untuk informasi ini.'">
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
    </dialog>
</section>
@endif
