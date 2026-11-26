<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <title>Hubungi Kami - Unitas Sistem Informasi</title>
    </x-slot:head>


    <x-navbar />

    <main class="flex-1 py-12 px-6 max-w-7xl mx-auto w-full space-y-12">
        
        <section class="text-center space-y-3">
            <h1 class="text-3xl md:text-5xl font-black text-slate-900 tracking-tight">
                Hubungi Kami
            </h1>
            <p class="text-slate-500 text-sm md:text-base max-w-2xl mx-auto font-medium">
                Punya pertanyaan, ajakan kolaborasi, atau butuh informasi? Hubungi Unitas Sistem Informasi melalui kanal resmi di bawah.
            </p>
        </section>

        <!-- Grid Cards Kontak -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Email Card -->
            <div class="bg-white rounded-3xl p-8 border border-slate-200 shadow-xs space-y-4 hover:border-[#334EAC] transition-all">
                <div class="w-12 h-12 rounded-2xl bg-[#334EAC]/10 text-[#334EAC] flex items-center justify-center font-black text-xl">
                    <svg  aria-hidden="true" class="inline-block h-6 w-6 shrink-0 align-middle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </div>
                <div class="space-y-1">
                    <h3 class="text-lg font-black text-slate-900">Email Resmi</h3>
                    <p class="text-xs text-slate-500 font-medium">Kirim surat resmi atau pertanyaan kemitraan.</p>
                </div>
                <a href="mailto:{{ $kontakData['email'] }}" class="inline-block text-xs font-black text-[#334EAC] hover:underline break-all">
                    {{ $kontakData['email'] }}
                </a>
            </div>

            <!-- WhatsApp Card -->
            <div class="bg-white rounded-3xl p-8 border border-slate-200 shadow-xs space-y-4 hover:border-[#334EAC] transition-all">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-black text-xl">
                    <svg  aria-hidden="true" class="inline-block h-6 w-6 shrink-0 align-middle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a9 9 0 0 1-13 8L3 21l1.5-5A9 9 0 1 1 21 11.5Z"/></svg>
                </div>
                <div class="space-y-1">
                    <h3 class="text-lg font-black text-slate-900">WhatsApp Official</h3>
                    <p class="text-xs text-slate-500 font-medium">Tanyakan informasi kegiatan melalui WhatsApp pengurus.</p>
                </div>
                <a href="https://wa.me/{{ $kontakData['whatsapp'] }}" target="_blank" class="inline-block text-xs font-black text-emerald-600 hover:underline">
                    Hubungi via WhatsApp &rarr;
                </a>
            </div>

            <!-- Sekretariat Card -->
            <div class="bg-white rounded-3xl p-8 border border-slate-200 shadow-xs space-y-4 hover:border-[#334EAC] transition-all">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center font-black text-xl">
                    <svg  aria-hidden="true" class="inline-block h-6 w-6 shrink-0 align-middle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                </div>
                <div class="space-y-1">
                    <h3 class="text-lg font-black text-slate-900">Sekretariat Unitas</h3>
                    <p class="text-xs text-slate-500 font-medium leading-relaxed">
                        {{ $kontakData['sekretariat'] ?? 'Kampus A Unindra Rancho' }}
                    </p>
                </div>
                <span class="inline-block text-[11px] font-bold text-slate-400">
                    {{ $kontakData['jam_layanan'] ?? '' }}
                </span>
            </div>
        </section>

    </main>

    <x-footer />
</x-site-layout>
