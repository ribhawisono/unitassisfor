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

<aside class="space-y-4 bg-slate-900 p-4 text-white md:w-56 md:shrink-0 md:p-6">
    <p class="text-lg font-extrabold">Admin Unitas SI</p>
    <nav class="grid grid-cols-2 gap-1 text-sm font-semibold md:grid-cols-1" aria-label="Navigasi admin">
        @foreach ($links as [$route, $pattern, $label])
            <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
               @class(['rounded-lg px-3 py-2 focus-visible:ring-2 focus-visible:ring-[#334EAC]', 'bg-[#334EAC] text-white' => request()->routeIs($pattern), 'text-slate-300 hover:bg-slate-800 hover:text-white' => !request()->routeIs($pattern)])>
                {{ $label }}
            </a>
        @endforeach
        <a href="{{ url('/') }}" class="rounded-lg px-3 py-2 text-slate-300 hover:bg-slate-800 hover:text-white">Lihat website</a>
        <form action="{{ route('logout') }}" method="POST" class="md:mt-3 md:border-t md:border-slate-700 md:pt-3">
            @csrf
            <button type="submit" class="rounded-lg px-3 py-2 text-rose-200 hover:bg-slate-800">Keluar</button>
        </form>
    </nav>
</aside>
