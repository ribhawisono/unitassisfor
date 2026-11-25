@props([
    'data' => null,
    'brand' => null,
    'navItems' => null,
])

@php
    if (!$data) {
        $jsonPath = base_path('data/unitas.json');
        $jsonData = file_exists($jsonPath) ? json_decode(file_get_contents($jsonPath), true) : [];
    } else {
        $jsonData = $data;
    }

    $brand = $brand ?? ($jsonData['brand'] ?? [
        'name' => 'Unitas Sistem Informasi',
        'short_name' => 'Unitas SI',
        'logo' => 'images/logo-unitas.svg',
        'alt' => 'Logo Unitas SI'
    ]);

    $navItems = $navItems ?? ($jsonData['navigation'] ?? []);
@endphp

@php
    $focus = 'focus-visible:ring-2 focus-visible:ring-[#334EAC] focus-visible:ring-offset-2';
@endphp

<header class="sticky top-0 z-50 w-full border-b border-slate-200 bg-white"
        x-data="{ mobileOpen: false }"
        @keydown.escape="if (mobileOpen && !$event.defaultPrevented) { mobileOpen = false; $refs.mobileToggle.focus() }">
    <nav class="mx-auto flex w-full max-w-[1440px] items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8" aria-label="Navigasi utama">
        <a href="{{ url('/') }}" class="shrink-0 rounded-lg p-1 {{ $focus }}">
            <img src="{{ asset('images/logo-unitas.png') }}" alt="{{ $brand['alt'] ?? 'Logo Unitas SI' }}"
                 width="44" height="44" class="h-9 w-9 object-contain sm:h-11 sm:w-11">
        </a>

        <ul class="hidden flex-wrap items-center justify-end gap-1 text-xs font-bold lg:flex xl:text-sm">
            @foreach ($navItems as $item)
                <x-nav-item :item="$item" :id="'desktop-nav-'.$loop->index" :focus="$focus" />
            @endforeach
        </ul>

        <button type="button" x-ref="mobileToggle" @click="mobileOpen = !mobileOpen"
                :aria-expanded="mobileOpen.toString()" aria-controls="mobile-nav-menu"
                :aria-label="mobileOpen ? 'Tutup navigasi' : 'Buka navigasi'"
                class="rounded-lg p-2 text-[#334EAC] lg:hidden {{ $focus }}">
            <svg x-show="!mobileOpen" aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <svg x-cloak x-show="mobileOpen" aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" d="m6 6 12 12M6 18 18 6"/>
            </svg>
        </button>
    </nav>

    <nav id="mobile-nav-menu" x-cloak x-show="mobileOpen"
         class="max-h-[calc(100dvh-4.5rem)] overflow-y-auto border-t border-slate-200 bg-white px-4 py-3 lg:!hidden"
         aria-label="Navigasi seluler">
        <ul class="space-y-1 text-sm font-bold">
            @foreach ($navItems as $item)
                <x-nav-item :item="$item" :id="'mobile-nav-'.$loop->index" :focus="$focus" mobile />
            @endforeach
        </ul>
    </nav>
</header>
