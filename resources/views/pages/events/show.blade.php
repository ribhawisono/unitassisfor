@php
    $paragraf = collect(preg_split('/\R\s*\R/', trim($event['description'] ?? '')))
        ->map(fn ($p) => trim($p))
        ->filter()
        ->values();

    $coverUrl = $event['cover_image'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $event['title'] }} - Unitas Sistem Informasi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="w-full min-h-screen bg-slate-50 text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">

    <x-navbar />

    <main class="flex-1 w-full max-w-[1440px] px-6 lg:px-12 py-10 mx-auto space-y-12">

        <div>
            <a href="{{ url('/events') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800 transition-colors inline-flex items-center gap-2">
                &larr; Kembali ke Daftar Event
            </a>
        </div>

        <article class="bg-white rounded-3xl overflow-hidden border border-slate-200 shadow-sm">
            @if($coverUrl)
                <div class="w-full aspect-video max-h-96 bg-slate-100 overflow-hidden">
                    <img src="{{ $coverUrl }}" alt="{{ $event['title'] }}" class="w-full h-full object-cover object-center">
                </div>
            @endif

            <div class="p-8 md:p-12 space-y-6">
                <div class="flex flex-wrap items-center gap-4">
                    <span class="text-sm font-bold text-[#334EAC]">{{ $event['category'] ?? 'Event' }}</span>
                    <span class="text-xs font-semibold text-slate-500">{{ $event['date_label'] ?? $event['date'] }}</span>
                </div>

                <h1 class="text-3xl sm:text-4xl md:text-5xl font-black text-slate-900 leading-tight">
                    {{ $event['title'] }}
                </h1>

                @if(!empty($event['excerpt']))
                    <p class="text-base sm:text-lg font-semibold text-slate-700 leading-relaxed max-w-4xl">
                        {{ $event['excerpt'] }}
                    </p>
                @endif

                <div class="space-y-5 text-slate-600 text-sm md:text-base leading-relaxed max-w-4xl">
                    @foreach($paragraf as $p)
                        <p>{!! nl2br(e($p)) !!}</p>
                    @endforeach
                </div>
            </div>
        </article>

        <section class="space-y-6">
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                Dokumentasi {{ $event['title'] }}
            </h2>

            @if ($documentationUrl)
                <a href="{{ $documentationUrl }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex rounded-xl bg-[#334EAC] px-5 py-3 text-sm font-bold text-white">
                    Buka Dokumentasi Lengkap (Google Drive)
                </a>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                @forelse($photos as $photo)
                    <div class="group relative rounded-2xl overflow-hidden aspect-[4/3] bg-slate-900 border border-slate-200">
                        <img src="{{ $photo }}" loading="lazy"
                             alt="Dokumentasi {{ $event['title'] }}"
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    </div>
                @empty
                    @unless ($documentationUrl)
                    <div class="col-span-full py-12 text-center text-slate-400 text-sm border border-dashed border-slate-200 rounded-2xl">
                        Belum ada foto dokumentasi untuk event ini.
                    </div>
                    @endunless
                @endforelse
            </div>
        </section>

    </main>

    <x-footer />

</body>
</html>