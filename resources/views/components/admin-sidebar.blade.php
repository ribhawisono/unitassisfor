@php
    $links = [
        ['admin.dashboard', 'admin.dashboard', 'Dashboard'],
        ['admin.submissions', 'admin.submissions*', 'Kurasi Artikel'],
        ['admin.aspirasi', 'admin.aspirasi*', 'Aspirasi Mahasiswa'],
        ['admin.articles', 'admin.articles*', 'Artikel Admin'],
        ['admin.events', 'admin.events*', 'Kelola Event'],
        ['admin.informasi', 'admin.informasi*', 'Kelola Informasi'],
        ['admin.modul', 'admin.modul*', 'Modul Perkuliahan'],
        ['admin.members', 'admin.members*', 'Kelola Pengurus'],
    ];
@endphp

<div x-data="{ open: false }" @keydown.escape.window="open = false" class="lg:contents">
    <header class="sticky top-0 z-40 flex h-14 items-center justify-between bg-slate-900 px-4 text-white lg:hidden">
        <p class="text-base font-extrabold">Admin Unitas SI</p>
        <button type="button" @click="open = !open" :aria-expanded="open.toString()"
                :aria-label="open ? 'Tutup menu admin' : 'Buka menu admin'"
                class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-white hover:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]">
            <svg x-show="!open" aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <svg x-show="open" x-cloak aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
            </svg>
        </button>
    </header>

    <div x-show="open" x-cloak x-transition.opacity @click="open = false"
         class="fixed inset-0 z-40 bg-slate-950/60 lg:hidden" aria-hidden="true"></div>

    <aside x-show="open" x-cloak x-transition:enter="transition transform ease-out duration-200"
           x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition transform ease-in duration-150" x-transition:leave-start="translate-x-0"
           x-transition:leave-end="-translate-x-full" @click.outside="open = false"
           class="fixed inset-y-14 left-0 z-50 w-72 overflow-y-auto bg-slate-900 p-4 text-white shadow-2xl lg:static lg:inset-y-0 lg:z-auto lg:block lg:h-screen lg:w-56 lg:shrink-0 lg:overflow-y-auto lg:p-6 lg:shadow-none">
        <p class="mb-4 hidden text-lg font-extrabold lg:block">Admin Unitas SI</p>
        <nav class="space-y-1 text-sm font-semibold" aria-label="Navigasi admin">
            @foreach ($links as [$route, $pattern, $label])
                <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                   @click="open = false"
                   @class(['block rounded-lg px-3 py-2 focus-visible:ring-2 focus-visible:ring-[#334EAC]', 'bg-[#334EAC] text-white' => request()->routeIs($pattern), 'text-slate-300 hover:bg-slate-800 hover:text-white' => !request()->routeIs($pattern)])>
                    {{ $label }}
                </a>
            @endforeach
            <a href="{{ url('/') }}" @click="open = false" class="block rounded-lg px-3 py-2 text-slate-300 hover:bg-slate-800 hover:text-white">Lihat website</a>
            <form action="{{ route('logout') }}" method="POST" class="mt-3 border-t border-slate-700 pt-3">
                @csrf
                <button type="submit" class="rounded-lg px-3 py-2 text-rose-200 hover:bg-slate-800">Keluar</button>
            </form>
        </nav>
    </aside>
</div>
