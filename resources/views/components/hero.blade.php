@props(['data' => null])

@php
    $jsonData = $data ?? app(\App\Services\SiteSettings::class)->unitas();

    $heroData     = $jsonData['hero'] ?? [];
    $badge        = $heroData['badge']   ?? 'Selamat datang di Unitas SI';
    $title        = $heroData['title']   ?? 'Wadah Kreasi dan Kolaborasi Mahasiswa Sistem Informasi';
    $tagline      = $heroData['tagline'] ?? 'Jadwal kuliah, kurikulum, dan kegiatan Sistem Informasi Unindra, semuanya dalam satu tempat.';
    $ctaPrimary   = $heroData['cta_primary']   ?? ['text' => 'About Us', 'url' => '/about/unitas'];
    $ctaSecondary = $heroData['cta_secondary'] ?? ['text' => 'Lihat Kegiatan', 'url' => '/events'];

    $slides = collect($heroData['slides'] ?? [
        ['src' => 'images/IMG-20260823-WA0068.jpg', 'alt' => 'Dokumentasi kegiatan Unitas Sistem Informasi', 'label' => 'Belajar', 'focus' => 'center 35%', 'duration' => 6000],
        ['src' => 'images/IMG_5225.JPG', 'alt' => 'Kegiatan mahasiswa Unitas Sistem Informasi', 'label' => 'Berkolaborasi', 'focus' => 'center 40%', 'duration' => 6000],
    ])->map(fn ($s) => [
        'src'      => asset($s['src']),
        'alt'      => $s['alt'] ?? '',
        'label'    => $s['label'] ?? '',
        'focus'    => $s['focus'] ?? 'center',
        'duration' => (int) ($s['duration'] ?? 6000),
    ])->values()->all();
@endphp

<section class="w-full max-w-[1440px] px-6 lg:px-12 py-8 md:py-12 mx-auto"
         aria-labelledby="hero-title"
         x-data="heroRotator(@js($slides))">

    <div class="group transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-2xl"
         style="position: relative; width: 100%; min-height: 600px; background: #072B63; border-radius: 24px; overflow: hidden;">

        {{-- Slide foto --}}
        <template x-for="(slide, i) in slides" :key="i">
            <div :style="`position: absolute; inset: 0; z-index: 0; transition: ${reduce ? 'none' : 'opacity 1000ms ease, clip-path 1000ms ease'}; opacity: ${index === i ? 1 : 0}; clip-path: ${index === i ? 'inset(0 0 0 0)' : (i % 2 === 0 ? 'inset(0 100% 0 0)' : 'inset(0 0 0 100%)')};`">
                <img :src="slide.src"
                     :alt="index === i ? slide.alt : ''"
                     :loading="i === 0 ? 'eager' : 'lazy'"
                     :fetchpriority="i === 0 ? 'high' : 'auto'"
                     class="transition-transform duration-700 ease-out group-hover:scale-105"
                     :style="`width: 100%; height: 100%; object-fit: cover; object-position: ${slide.focus};`"
                     decoding="async">
            </div>
        </template>

        {{-- Overlay gelap di kiri supaya teks terbaca --}}
        <div style="position: absolute; inset: 0; z-index: 10; background: linear-gradient(to right, rgba(7,43,99,0.92) 0%, rgba(7,43,99,0.6) 55%, rgba(7,43,99,0.15) 100%);"></div>

        {{-- Konten --}}
        <div style="position: relative; z-index: 20; min-height: 600px; display: flex; align-items: center;">
            <div class="w-full max-w-3xl px-6 sm:px-10 lg:px-16 py-20">

                <p class="text-base sm:text-lg font-semibold text-white">
                    {{ $badge }}
                </p>

                <h1 id="hero-title" class="mt-3 text-3xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-white">
                    {{ $title }}
                </h1>

                <p class="mt-5 max-w-xl text-base sm:text-lg leading-relaxed text-white">
                    {{ $tagline }}
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="/informasi/akademis#jadwal"
                       class="inline-flex min-h-11 items-center rounded-full bg-[#334EAC] px-6 py-3 text-sm font-semibold text-white hover:bg-[#293f8b]">
                        Cek Jadwal Kelas
                    </a>

                    <a href="{{ url($ctaPrimary['url']) }}"
                       class="group/cta inline-flex items-center gap-2 rounded-full border border-white bg-white px-6 py-3 text-sm font-semibold text-[#072B63] shadow-lg transition-all duration-300 ease-out hover:-translate-y-1 hover:border-[#334EAC] hover:bg-[#334EAC] hover:text-white hover:shadow-xl">
                        <span>{{ $ctaPrimary['text'] }}</span>
                        <svg class="size-4 transition-transform duration-300 group-hover/cta:translate-x-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </a>

                    <a href="{{ url($ctaSecondary['url']) }}"
                       class="group/cta inline-flex items-center gap-2 rounded-full border border-white bg-transparent px-6 py-3 text-sm font-semibold text-white transition-all duration-300 ease-out hover:-translate-y-1 hover:border-[#334EAC] hover:bg-[#334EAC] hover:shadow-xl">
                        <span>{{ $ctaSecondary['text'] }}</span>
                        <svg class="size-4 transition-transform duration-300 group-hover/cta:translate-x-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>

        {{-- Label slide dan kontrol --}}
        <div style="position: absolute; left: 0; right: 0; bottom: 0; z-index: 20; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 0 24px 24px;">
            <p class="text-xs sm:text-sm font-medium text-white">
                <span x-text="slides[index]?.label"></span>
                <span x-show="slides.length" x-text="`(${index + 1}/${slides.length})`"></span>
            </p>

            <div style="display: flex; align-items: center; gap: 8px;">
                <template x-for="(slide, i) in slides" :key="i">
                    <button type="button" @click="go(i)"
                            :aria-label="`Tampilkan foto ${i + 1}`"
                            :style="`position: relative; height: 6px; width: ${index === i ? 40 : 16}px; overflow: hidden; border-radius: 9999px; border: 0; cursor: pointer; background: rgba(255,255,255,0.4);`">
                        <span :style="`position: absolute; top: 0; bottom: 0; left: 0; background: #fff; width: ${index === i ? progress : 0}%;`"></span>
                    </button>
                </template>
            </div>
        </div>
    </div>
</section>

@once
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('heroRotator', (slides) => ({
            slides,
            index: 0,
            progress: 0,
            elapsed: 0,
            startedAt: 0,
            raf: null,
            reduce: window.matchMedia('(prefers-reduced-motion: reduce)').matches,

            init() {
                if (!this.reduce && this.slides.length > 1) this.play();
            },

            go(i) {
                cancelAnimationFrame(this.raf);
                this.index = i;
                this.elapsed = 0;
                this.progress = 0;
                if (!this.reduce && this.slides.length > 1) this.play();
            },

            play() {
                cancelAnimationFrame(this.raf);
                this.startedAt = performance.now() - this.elapsed;
                const tick = (now) => {
                    const t = now - this.startedAt;
                    const d = this.slides[this.index].duration;
                    this.progress = Math.min(100, (t / d) * 100);
                    if (t >= d) {
                        this.go((this.index + 1) % this.slides.length);
                        return;
                    }
                    this.raf = requestAnimationFrame(tick);
                };
                this.raf = requestAnimationFrame(tick);
            },
        }));
    });
</script>
@endonce
