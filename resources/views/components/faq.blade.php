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

    $faqs = $jsonData['faq'] ?? [
        [
            'question' => 'Gimana cara bergabung menjadi anggota Unitas SI?',
            'answer' => 'Kamu bisa mendaftar saat masa Open Recruitment (Oprec) dibuka untuk mahasiswa aktif Program Studi Sistem Informasi. Ikuti akun media sosial kami agar tidak ketinggalan pengumumannya.',
        ],
        [
            'question' => 'Kapan Open Recruitment pengurus Unitas SI diadakan?',
            'answer' => 'Open Recruitment biasanya dibuka pada awal semester ganjil setelah masa pengenalan kampus selesai. Informasi jadwal lengkap dan link pendaftaran akan dibagikan di website dan media sosial resmi.',
        ],
        [
            'question' => 'Bagaimana cara mengambil atribut resmi mahasiswa SI?',
            'answer' => 'Pengambilan atribut seperti PDH atau jaket himpunan dikoordinasikan langsung melalui Divisi Komwira. Kamu bisa cek jadwal pengambilan dan konfirmasi pesanan di menu Informasi Atribut.',
        ],
        [
            'question' => 'Bisa nggak mahasiswa umum mengirim artikel atau karya tulis ke website ini?',
            'answer' => 'Bisa banget! Kamu bisa mengirimkan draf artikel melalui menu Partisipasi lalu pilih Tulis Artikel. Tulisan yang lolos kurasi tim redaksi akan dipublikasikan di halaman blog resmi kami.',
        ],
    ];
@endphp

@if(!empty($faqs))
<section class="relative w-full max-w-[1440px] px-6 lg:px-12 py-16 mx-auto overflow-hidden" aria-labelledby="faq-title">
    {{-- Header Section --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 md:mb-10 gap-4">
        <div>
            <h2 id="faq-title" class="text-2xl sm:text-3xl md:text-4xl font-black text-slate-900">
                Pertanyaan yang Sering Diajukan
            </h2>
        </div>
        <p class="text-xs sm:text-sm font-medium text-slate-600 max-w-md leading-relaxed md:text-right">
            Jawaban seputar kegiatan organisasi, pendaftaran pengurus, atribut, dan kontribusi tulisan.
        </p>
    </div>

    {{-- Native Details & Summary List --}}
    <div class="space-y-4 max-w-4xl mx-auto">
        @foreach($faqs as $faq)
            <details class="group relative overflow-hidden rounded-xl bg-white border border-slate-200 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC] p-6 [&_summary::-webkit-details-marker]:hidden"
                     {{ $loop->first ? 'open' : '' }}>
                <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>
                <summary class="relative z-10 flex items-center justify-between gap-4 cursor-pointer font-bold text-slate-900 group-hover:text-[#334EAC] transition-colors select-none text-base sm:text-lg">
                    <span>{{ $faq['question'] }}</span>
                    <svg class="w-5 h-5 text-[#334EAC] group-open:rotate-180 transition-transform duration-200 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                </summary>

                <div class="relative z-10 mt-3 text-sm text-slate-600 leading-relaxed font-normal">
                    <p>{{ $faq['answer'] }}</p>
                </div>
            </details>
        @endforeach
    </div>
</section>
@endif

