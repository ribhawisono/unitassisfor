<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <meta name="description" content="Program Studi Sistem Informasi Universitas Indraprasta PGRI">

    <title>Program Studi Sistem Informasi - Universitas Indraprasta PGRI</title>
    </x-slot:head>


    <x-navbar />

    <main class="flex-1 py-12 px-6 max-w-7xl mx-auto w-full space-y-16">
        
        <!-- Section Utama Mengikuti Lebar Wrapper Unitas -->
        <section class="py-12 bg-transparent">
            <div class="max-w-6xl mx-auto px-6 space-y-16">
                
                <!-- Hero Section: Narasi Kiri, Logo Kanan -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                    <div class="lg:col-span-7 flex flex-col gap-6">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">ABOUT US</span>
                        <div>
                            <h1 class="text-3xl md:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_prodi')['judul'] ?? '') !!}</h1>
                        </div>
                        <p class="text-slate-600 text-sm md:text-base leading-relaxed text-justify font-medium">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_prodi')['pendahuluan'] ?? '') !!}</p>
                    </div>
                    <div class="lg:col-span-5 flex justify-center lg:justify-end">
                        <img src="{{ asset(app(\App\Services\SiteSettings::class)->get('brand')['prodi_logo']) }}" alt="Logo Prodi SI" class="w-64 md:w-80 h-auto object-contain drop-shadow-xl" onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                    </div>
                </div>

                <!-- Versi Naratif Mengalir (Lebar Terkontrol Sama Persis) -->
                <div class="max-w-5xl space-y-5 text-slate-600 text-sm md:text-base leading-relaxed text-justify font-medium">
                    <p>{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_prodi')['fasilitas'] ?? '') !!}</p>
                    <p>{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_prodi')['visi'] ?? '') !!}</p>
                    <p>{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_prodi')['misi'] ?? '') !!}</p>
                    <p>{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_prodi')['organisasi'] ?? '') !!}</p>
                </div>

                <!-- Bagian Komitmen Penutup -->
                <div class="max-w-4xl mx-auto text-center space-y-4 pt-8 border-t border-slate-200">
                    <h2 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_prodi')['judul_komitmen'] ?? '') !!}</h2>
                    <p class="text-slate-600 text-xs md:text-sm leading-relaxed font-medium">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_prodi')['komitmen'] ?? '') !!}</p>
                </div>

                <!-- CTA Pendaftaran -->
                <div class="text-center py-6 space-y-4">
                    <h2 class="text-xl md:text-3xl font-extrabold text-slate-900 leading-snug">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_prodi')['ajakan'] ?? '') !!}</h2>
                    <div class="pt-4">
                        <a href="{{ url('/informasi/akademis') }}" class="inline-flex items-center justify-center px-8 py-4 rounded-full bg-[#334EAC] text-white font-extrabold text-xs tracking-wider uppercase shadow-md hover:bg-[#334EAC] hover:shadow-lg hover:-translate-y-0.5 transition-all">
                            Lihat Pusat Informasi Akademis &rarr;
                        </a>
                    </div>
                </div>

                <!-- Graphic Banner Bottom -->
                <div class="flex justify-center">
                    <img loading="lazy" decoding="async" width="1290" height="720" src="{{ asset('images/banner-unitas-prodi.png') }}" alt="Banner Unitas & Prodi" class="w-full max-w-4xl h-auto rounded-3xl object-cover shadow-md" onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                </div>

            </div>
        </section>

        @if(!empty($academicFaqs))<section class="mx-auto max-w-5xl space-y-3 border-t border-slate-200 py-10" aria-label="FAQ Program Studi dan Mahasiswa Baru"><h2 class="text-2xl font-bold">Pertanyaan Mahasiswa Baru</h2>@foreach($academicFaqs as $faq)<details class="rounded-xl border p-4"><summary class="cursor-pointer font-semibold">{{ $faq['question'] }}</summary><p class="mt-3 text-sm text-slate-600">{{ $faq['answer'] }}</p></details>@endforeach</section>@endif
    </main>

    <x-footer />
</x-site-layout>
