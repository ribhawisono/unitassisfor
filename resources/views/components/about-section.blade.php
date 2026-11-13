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

    $prodi = $jsonData['about'] ?? [
        'label'       => 'PROGRAM STUDI',
        'title'       => 'Program Studi Sistem Informasi',
        'description' => 'Program Studi Sistem Informasi Universitas Indraprasta PGRI membekali mahasiswa dengan kemampuan analitis, perancangan sistem, dan penguasaan teknologi terkini. Kurikulum disusun adaptif sesuai perkembangan dunia industri digital untuk membentuk lulusan yang kompeten.',
        'cta_text'    => 'Selengkapnya',
        'cta_url'     => '/about/prodi',
    ];

    $unitas = $jsonData['unitas_about'] ?? [
        'label'       => 'UNITAS SI',
        'title'       => 'Unitas Sistem Informasi',
        'description' => 'Unitas Sistem Informasi adalah wadah berkumpul, berkolaborasi, dan mengembangkan potensi bagi mahasiswa Sistem Informasi. Melalui berbagai program kerja dan komunitas belajar, kami hadir untuk mendukung perjalanan akademik dan organisasi kamu.',
        'cta_text'    => 'Selengkapnya',
        'cta_url'     => '/about/unitas',
    ];
@endphp

<section id="about" class="relative w-full max-w-[1440px] px-6 lg:px-12 py-16 mx-auto" aria-labelledby="about-section-heading">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-stretch">

        {{-- Left Column: Program Studi --}}
        <div class="group relative overflow-hidden p-8 rounded-xl bg-white border border-slate-200 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC] flex flex-col justify-between">
            <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>
            <div class="relative z-10">
                <p class="text-sm font-semibold text-[#334EAC]">
                    {{ $prodi['label'] }}
                </p>

                <h2 id="about-section-heading" class="mt-3 text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 leading-snug transition-colors group-hover:text-[#334EAC]">
                    {{ $prodi['title'] }}
                </h2>

                <p class="mt-4 sm:mt-5 text-slate-600 text-sm sm:text-base leading-relaxed">
                    {{ $prodi['description'] }}
                </p>
            </div>

            <div class="mt-8 pt-4 flex items-center justify-between">
                <a href="{{ url($prodi['cta_url'] ?? '/about/prodi') }}"
                   class="inline-flex items-center gap-2 text-sm font-semibold text-[#334EAC] hover:text-[#072B63] transition-colors">
                    <span>{{ $prodi['cta_text'] ?? 'Selengkapnya' }}</span>
                    <span class="transition-transform duration-300 group-hover:translate-x-1.5">&rarr;</span>
                </a>
            </div>
        </div>

        {{-- Right Column: Unitas SI --}}
        <div class="group relative overflow-hidden p-8 rounded-xl bg-white border border-slate-200 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC] flex flex-col justify-between">
            <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>
            <div class="relative z-10">
                <p class="text-sm font-semibold text-[#334EAC]">
                    {{ $unitas['label'] }}
                </p>

                <h2 class="mt-3 text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 leading-snug transition-colors group-hover:text-[#334EAC]">
                    {{ $unitas['title'] }}
                </h2>

                <p class="mt-4 sm:mt-5 text-slate-600 text-sm sm:text-base leading-relaxed">
                    {{ $unitas['description'] }}
                </p>
            </div>

            <div class="mt-8 pt-4 flex items-center justify-between">
                <a href="{{ url($unitas['cta_url'] ?? '/about/unitas') }}"
                   class="inline-flex items-center gap-2 text-sm font-semibold text-[#334EAC] hover:text-[#072B63] transition-colors">
                    <span>{{ $unitas['cta_text'] ?? 'Selengkapnya' }}</span>
                    <span class="transition-transform duration-300 group-hover:translate-x-1.5">&rarr;</span>
                </a>
            </div>
        </div>

    </div>
</section>
