@php
    $identity=app(\App\Services\SiteSettings::class)->get('brand');
    $activePeriod=\App\Models\Period::where('is_active',true)->latest('id')->first();
    $activeMembers=$activePeriod ? \App\Models\Member::where('period_id',$activePeriod->id)->get(['id','division_id']) : collect();
@endphp
<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <meta name="description" content="Unit Aktivitas Mahasiswa Sistem Informasi Unindra">

    <title>Unitas Sistem Informasi - Unindra</title>
    </x-slot:head>


    <x-navbar />

    <main class="flex-1 py-12 px-6 max-w-7xl mx-auto w-full space-y-16">
        
<!-- Section Utama Profil & Narasi Organisasi (Pro Typography Spacing Fix) -->
<section class="py-20 bg-transparent">
    <div class="max-w-6xl mx-auto px-6">
        <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">ABOUT US</span>
        
        {{-- 1. Hero / About Us --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <!-- Kolom Kiri: Teks Naratif -->
            <div class="lg:col-span-7 flex flex-col gap-6">
                <div>
                    <h1 class="text-4xl md:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul'] ?? '') !!}</h1>
                </div>
                <div class="flex flex-col gap-5 text-sm md:text-base text-slate-600 leading-relaxed text-justify">
                    <p>{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['pendahuluan'] ?? '') !!}</p>
                    <p>{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['tujuan'] ?? '') !!}</p>
                    <p>{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['kolaborasi'] ?? '') !!}</p>
                </div>
            </div>

            <!-- Kolom Kanan: Logo -->
            <div class="lg:col-span-5 flex justify-center lg:justify-end">
                <img src="{{ asset($identity['profile_logo']) }}" alt="Logo Unitas SI" class="w-64 h-64 md:w-80 md:h-80 object-contain">
            </div>
        </div>

        {{-- VISI & MISI UNITAS SI (DIPINDAHKAN KE SINI) --}}
        <div class="max-w-5xl space-y-8 pt-12 mt-16 border-t border-slate-200">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight mb-3">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul_visi'] ?? '') !!}</h2>
                <p class="text-sm md:text-base text-slate-600 leading-relaxed text-justify font-medium">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['visi'] ?? '') !!}</p>
            </div>

            <div>
                <h2 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight mb-4">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul_misi'] ?? '') !!}</h2>
                <ol class="space-y-3 text-sm md:text-base text-slate-600 leading-relaxed list-decimal list-inside font-medium">
                    <li class="text-justify pl-1">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['misi_kreativitas'] ?? '') !!}</li>
                    <li class="text-justify pl-1">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['misi_kegiatan'] ?? '') !!}</li>
                    <li class="text-justify pl-1">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['misi_kemitraan'] ?? '') !!}</li>
                    <li class="text-justify pl-1">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['misi_kekeluargaan'] ?? '') !!}</li>
                </ol>
            </div>
        </div>

        {{-- 2. Our Story --}}
        <div class="max-w-5xl">
            <h2 class="text-2xl md:text-3xl font-bold text-slate-900 tracking-tight mt-16">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul_sejarah'] ?? '') !!}</h2>
            <div class="flex flex-col gap-3 mt-4">
                <p class="text-slate-600 leading-relaxed text-justify">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['sejarah_awal'] ?? '') !!}</p>
                <p class="text-slate-600 leading-relaxed text-justify">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['sejarah_kepengurusan'] ?? '') !!}</p>
            </div>
        </div>

        {{-- 3. Core Statement --}}
        <div class="max-w-5xl">
            <div class="mt-16 pt-4">
                <p class="text-2xl md:text-3xl font-bold text-slate-900 leading-snug tracking-tight">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['kutipan'] ?? '') !!}</p>
            </div>
            <p class="text-slate-600 leading-relaxed text-justify mt-4">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['penjelasan_kutipan'] ?? '') !!}</p>
        </div>

        {{-- 4. What We Do --}}
        <div>
            <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-16 mb-6">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul_pilar'] ?? '') !!}</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Card 1 -->
                <div class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group flex flex-col gap-3 cursor-default">
                    <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                    <span class="text-sm font-black text-slate-300 group-hover:text-[#334EAC] transition-colors relative z-10">01</span>
                    <h5 class="font-bold text-slate-900 text-lg leading-tight relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['pilar_akademik'] ?? '') !!}</h5>
                    <p class="text-sm text-slate-500 leading-relaxed relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['isi_pilar_akademik'] ?? '') !!}</p>
                </div>
                <!-- Card 2 -->
                <div class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group flex flex-col gap-3 cursor-default">
                    <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                    <span class="text-sm font-black text-slate-300 group-hover:text-[#334EAC] transition-colors relative z-10">02</span>
                    <h5 class="font-bold text-slate-900 text-lg leading-tight relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['pilar_kepemimpinan'] ?? '') !!}</h5>
                    <p class="text-sm text-slate-500 leading-relaxed relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['isi_pilar_kepemimpinan'] ?? '') !!}</p>
                </div>
                <!-- Card 3 -->
                <div class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group flex flex-col gap-3 cursor-default">
                    <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                    <span class="text-sm font-black text-slate-300 group-hover:text-[#334EAC] transition-colors relative z-10">03</span>
                    <h5 class="font-bold text-slate-900 text-lg leading-tight relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['pilar_kreativitas'] ?? '') !!}</h5>
                    <p class="text-sm text-slate-500 leading-relaxed relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['isi_pilar_kreativitas'] ?? '') !!}</p>
                </div>
                <!-- Card 4 -->
                <div class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group flex flex-col gap-3 cursor-default">
                    <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                    <span class="text-sm font-black text-slate-300 group-hover:text-[#334EAC] transition-colors relative z-10">04</span>
                    <h5 class="font-bold text-slate-900 text-lg leading-tight relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['pilar_pengabdian'] ?? '') !!}</h5>
                    <p class="text-sm text-slate-500 leading-relaxed relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['isi_pilar_pengabdian'] ?? '') !!}</p>
                </div>
            </div>
        </div>

        {{-- 5. Values --}}
        <div>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-16 mb-6">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul_nilai'] ?? '') !!}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="relative overflow-hidden p-5 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] flex flex-col gap-1 group cursor-default">
                    <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                    <h5 class="font-bold text-slate-900 group-hover:text-[#334EAC] transition-colors relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['nilai_kekeluargaan'] ?? '') !!}</h5>
                    <p class="text-sm text-slate-500 relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['isi_nilai_kekeluargaan'] ?? '') !!}</p>
                </div>
                <div class="relative overflow-hidden p-5 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] flex flex-col gap-1 group cursor-default">
                    <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                    <h5 class="font-bold text-slate-900 group-hover:text-[#334EAC] transition-colors relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['nilai_profesionalitas'] ?? '') !!}</h5>
                    <p class="text-sm text-slate-500 relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['isi_nilai_profesionalitas'] ?? '') !!}</p>
                </div>
                <div class="relative overflow-hidden p-5 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] flex flex-col gap-1 group cursor-default">
                    <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                    <h5 class="font-bold text-slate-900 group-hover:text-[#334EAC] transition-colors relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['nilai_kritis'] ?? '') !!}</h5>
                    <p class="text-sm text-slate-500 relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['isi_nilai_kritis'] ?? '') !!}</p>
                </div>
                <div class="relative overflow-hidden p-5 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] flex flex-col gap-1 group cursor-default">
                    <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                    <h5 class="font-bold text-slate-900 group-hover:text-[#334EAC] transition-colors relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['nilai_integritas'] ?? '') !!}</h5>
                    <p class="text-sm text-slate-500 relative z-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['isi_nilai_integritas'] ?? '') !!}</p>
                </div>
            </div>
        </div>

        {{-- 6. Our Direction --}}
        <div class="max-w-5xl">
            <h2 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight mt-16 mb-4">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul_arah'] ?? '') !!}</h2>
            <p class="text-sm text-slate-600 leading-relaxed text-justify mb-10">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['arah_pengembangan'] ?? '') !!}</p>
        </div>

</section>

<!-- SECTION MAKNA LOGO INTERAKTIF (PRECISE HOVER & SYNC GLOW) -->
        <section class="mt-20 space-y-12" x-data="{ activePart: null }">
            
            <!-- Judul Seksi -->
            <div class="max-w-xl">
                <h3 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul_logo'] ?? '') !!}</h3>
            </div>

            <!-- Grid Konten -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                
                <!-- KOLOM KIRI (2 ELEMEN) -->
                <div class="lg:col-span-4 flex flex-col gap-5">
                    <!-- 1. Simbol <> -->
                    <div @mouseenter="activePart = 'code'" 
                         @mouseleave="activePart = null"
                         class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group cursor-default flex items-center gap-5">
                        <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                        
                        <div class="w-20 h-20 shrink-0 rounded-xl p-1.5 bg-slate-50 border border-slate-200 flex items-center justify-center transition-transform duration-300 group-hover:scale-105 relative z-10">
                            <img src="{{ asset('images/logo-parts/simbol-code.png') }}" alt="Simbol Code" class="w-full h-full object-contain" onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                        </div>
                        
                        <div class="space-y-1 relative z-10">
                            <h4 class="text-sm font-extrabold text-slate-900 group-hover:text-[#334EAC] transition-colors uppercase tracking-wide">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['logo_kode'] ?? '') !!}</h4>
                            <p class="text-xs text-slate-500 leading-relaxed">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['makna_kode'] ?? '') !!}</p>
                        </div>
                    </div>

                    <!-- 2. Garis Sambung / -->
                    <div @mouseenter="activePart = 'slash'" 
                         @mouseleave="activePart = null"
                         class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group cursor-default flex items-center gap-5">
                        <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                        
                        <div class="w-20 h-20 shrink-0 rounded-xl p-1.5 bg-slate-50 border border-slate-200 flex items-center justify-center transition-transform duration-300 group-hover:scale-105 relative z-10">
                            <img src="{{ asset('images/logo-parts/simbol-slash.png') }}" alt="Garis Sambung" class="w-full h-full object-contain" onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                        </div>
                        
                        <div class="space-y-1 relative z-10">
                            <h4 class="text-sm font-extrabold text-slate-900 group-hover:text-[#334EAC] transition-colors uppercase tracking-wide">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['logo_garis'] ?? '') !!}</h4>
                            <p class="text-xs text-slate-500 leading-relaxed">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['makna_garis'] ?? '') !!}</p>
                        </div>
                    </div>
                </div>

                <!-- KOLOM TENGAH: LOGO SHOWCASE (SYNC ZOOM) -->
                <div class="lg:col-span-4 flex items-center justify-center py-4">
                    <div class="relative w-72 h-72 md:w-80 md:h-80 flex items-center justify-center p-6 rounded-3xl transition-all duration-500"
                         :class="activePart !== null ? 'bg-[#334EAC]/60 shadow-xl scale-105' : 'bg-transparent'">
                        
                        <img src="{{ asset('images/logo-parts/logo-full.png') }}" 
                             alt="Logo Unitas SI" 
                             :class="{
                                'scale-110 filter drop-shadow-[0_15px_25px_rgba(51,78,172,0.3)]': activePart !== null,
                                'scale-100 opacity-90': activePart === null
                             }"
                             class="w-full h-full object-contain transition-all duration-500 ease-out"
                             onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                    </div>
                </div>

                <!-- KOLOM KANAN (2 ELEMEN) -->
                <div class="lg:col-span-4 flex flex-col gap-5">
                    <!-- 3. Nyala Api -->
                    <div @mouseenter="activePart = 'fire'" 
                         @mouseleave="activePart = null"
                         class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group cursor-default flex items-center gap-5">
                        <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                        
                        <div class="w-20 h-20 shrink-0 rounded-xl p-1.5 bg-slate-50 border border-slate-200 flex items-center justify-center transition-transform duration-300 group-hover:scale-105 relative z-10">
                            <img src="{{ asset('images/logo-parts/simbol-api.png') }}" alt="3 Nyala Api" class="w-full h-full object-contain" onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                        </div>
                        
                        <div class="space-y-1 relative z-10">
                            <h4 class="text-sm font-extrabold text-slate-900 group-hover:text-[#334EAC] transition-colors uppercase tracking-wide">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['logo_api'] ?? '') !!}</h4>
                            <p class="text-xs text-slate-500 leading-relaxed">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['makna_api'] ?? '') !!}</p>
                        </div>
                    </div>

                    <!-- 4. Lingkaran -->
                    <div @mouseenter="activePart = 'circle'" 
                         @mouseleave="activePart = null"
                         class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group cursor-default flex items-center gap-5">
                        <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                        
                        <div class="w-20 h-20 shrink-0 rounded-xl p-1.5 bg-slate-50 border border-slate-200 flex items-center justify-center transition-transform duration-300 group-hover:scale-105 relative z-10">
                            <img src="{{ asset('images/logo-parts/simbol-lingkaran.png') }}" alt="Lingkaran" class="w-full h-full object-contain" onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                        </div>
                        
                        <div class="space-y-1 relative z-10">
                            <h4 class="text-sm font-extrabold text-slate-900 group-hover:text-[#334EAC] transition-colors uppercase tracking-wide">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['logo_lingkaran'] ?? '') !!}</h4>
                            <p class="text-xs text-slate-500 leading-relaxed">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['makna_lingkaran'] ?? '') !!}</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ELEMEN BAWAH: WARNA BIRU (FULL WIDTH) -->
            <div @mouseenter="activePart = 'blue'" 
                 @mouseleave="activePart = null"
                 class="relative overflow-hidden p-6 md:p-8 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group cursor-default flex flex-col md:flex-row items-center gap-6">
                <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>

                <div class="flex items-center gap-3 shrink-0 relative z-10">
                    <div class="w-16 h-16 md:w-20 md:h-20 rounded-xl p-1.5 bg-slate-50 border border-slate-200 flex items-center justify-center transition-transform duration-300 group-hover:scale-105">
                        <img src="{{ asset('images/logo-parts/simbol-warna1.png') }}" alt="Warna Biru Tua" class="w-full h-full object-contain" onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                    </div>
                    <div class="w-16 h-16 md:w-20 md:h-20 rounded-xl p-1.5 bg-slate-50 border border-slate-200 flex items-center justify-center transition-transform duration-300 group-hover:scale-105">
                        <img src="{{ asset('images/logo-parts/simbol-warna2.png') }}" alt="Warna Biru Muda" class="w-full h-full object-contain" onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                    </div>
                </div>

                <div class="space-y-1 text-center md:text-left flex-1 relative z-10">
                    <h4 class="text-sm font-extrabold text-slate-900 group-hover:text-[#334EAC] transition-colors uppercase tracking-wide">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['logo_warna'] ?? '') !!}</h4>
                    <p class="text-xs md:text-sm text-slate-500 leading-relaxed">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['makna_warna'] ?? '') !!}</p>
                </div>
            </div>

        </section>

        <!-- Section Kepengurusan & Statistik Terintegrasi (Frameless & Pro Hover) -->
<section class="py-16 bg-transparent">
    <div class="max-w-6xl mx-auto px-6 space-y-12">
        
        {{-- Header & Title --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <h3 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul_pengurus'] ?? '') !!}</h3>
            </div>
            <p class="text-xs md:text-sm text-slate-900 max-w-sm">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['ringkasan_pengurus'] ?? '') !!}</p>
        </div>

        {{-- Stat Grid dengan Efek Hover Kartu Premium --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
            
            <!-- Stat 1 -->
            <div class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group flex flex-col gap-2 cursor-default">
                <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                <span class="text-xs font-bold text-slate-400 uppercase tracking-widest relative z-10">Tahun Berdiri</span>
                <span class="text-3xl font-black text-slate-900 relative z-10">{{ $identity['founding_year'] }}</span>
            </div>

            <!-- Stat 2 -->
            <div class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group flex flex-col gap-2 cursor-default">
                <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                <span class="text-xs font-bold text-slate-400 uppercase tracking-widest relative z-10">Periode Aktif</span>
                <span class="text-3xl font-black text-[#334EAC] relative z-10">{{ $activePeriod?->label ?? 'Belum ditetapkan' }}</span>
            </div>

            <!-- Stat 3 -->
            <div class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group flex flex-col gap-2 cursor-default">
                <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                <span class="text-xs font-bold text-slate-400 uppercase tracking-widest relative z-10">Pengurus Aktif</span>
                <span class="text-3xl font-black text-slate-900 relative z-10">{{ $activeMembers->count() }} <span class="text-base font-semibold text-slate-500">Orang</span></span>
            </div>

            <!-- Stat 4 -->
            <div class="relative overflow-hidden p-6 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#334EAC]/20 hover:border-[#334EAC] group flex flex-col gap-2 cursor-default">
                <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>
                <span class="text-xs font-bold text-slate-400 uppercase tracking-widest relative z-10">Struktur Divisi</span>
                <span class="text-3xl font-black text-slate-900 relative z-10">{{ $activeMembers->pluck('division_id')->unique()->count() }} <span class="text-base font-semibold text-slate-500">Divisi</span></span>
            </div>

        </div>

        {{-- Footer CTA dengan Efek Hover Kartu Premium --}}
        <div class="relative overflow-hidden p-6 md:p-8 rounded-2xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-[#334EAC]/10 hover:border-[#334EAC] group flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out"></div>

            <div class="relative z-10">
                <h4 class="text-base font-bold text-slate-900">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['judul_ajakan_pengurus'] ?? '') !!}</h4>
                <p class="text-xs text-slate-500 mt-1">{!! \App\Support\ArticleHtml::sanitize(app(\App\Services\SiteSettings::class)->get('profile_unitas')['ajakan_pengurus'] ?? '') !!}</p>
            </div>
            
            <a href="{{ url('/about/struktural') }}" 
               class="relative z-10 inline-flex items-center justify-center px-6 py-3 rounded-xl bg-[#334EAC] text-white font-bold text-xs tracking-wider uppercase shadow-sm hover:bg-[#334EAC] hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 shrink-0">
                Lihat Struktural Organisasi
            </a>
        </div>

    </div>
</section>

    </main>

    <x-footer />
</x-site-layout>
