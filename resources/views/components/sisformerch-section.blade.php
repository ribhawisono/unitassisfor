@php
    $jsonData = app(\App\Services\SiteSettings::class)->unitas();
    $merch = collect($jsonData['features'] ?? [])->firstWhere('id', 'sisformerch');
@endphp

@if($merch)
<section class="w-full max-w-[1440px] px-6 lg:px-12 py-16 mx-auto" aria-labelledby="sisformerch-title">
    <a href="{{ url($merch['link'] ?? '/shop') }}"
       class="group relative overflow-hidden rounded-xl bg-white border border-slate-200 shadow-sm p-8 md:p-10 flex flex-col md:flex-row md:items-center justify-between gap-6 transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC]">
        <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>

        <div class="relative z-10 space-y-3 max-w-2xl">
            <p class="text-sm font-semibold text-[#334EAC]">Merchandise Resmi</p>
            <h2 id="sisformerch-title" class="text-2xl sm:text-3xl font-black text-slate-900 transition-colors group-hover:text-[#334EAC]">
                {{ $merch['title'] }}
            </h2>
            <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                {{ $merch['description'] }}
            </p>
            <p class="text-xs font-semibold text-slate-500">{{ app(\App\Services\SiteSettings::class)->get('feature_shop')['coming_soon'] ? app(\App\Services\SiteSettings::class)->get('feature_shop')['status'] : 'Lihat katalog dan cara pemesanan.' }}</p>
        </div>

        <span class="relative z-10 inline-flex items-center gap-2 text-sm font-semibold text-[#334EAC] whitespace-nowrap">
            Lihat Sisformerch
            <span class="inline-block transition-transform duration-300 group-hover:translate-x-1.5" aria-hidden="true">&rarr;</span>
        </span>
    </a>
</section>
@endif