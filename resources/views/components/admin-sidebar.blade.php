@php
    $links = [
        ['admin.dashboard', 'admin.dashboard', 'Dashboard'],
        ['admin.settings', 'admin.settings*', 'Pengaturan Website'],
        ['admin.academic.index', 'admin.academic.*', 'Periode Akademik', 'terms'],
        ['admin.academic.index', 'admin.academic.*', 'Kelas', 'classes'],
        ['admin.academic.index', 'admin.academic.*', 'Jadwal Akademik', 'schedules'],
        ['admin.academic.index', 'admin.academic.*', 'Kalender Akademik', 'timelines'],
        ['admin.academic.index', 'admin.academic.*', 'Grup Mahasiswa', 'groups'],
        ['admin.academic.index', 'admin.academic.*', 'FAQ Akademik', 'faqs'],
        ['admin.submissions', 'admin.submissions*', 'Kurasi Artikel'],
        ['admin.aspirasi', 'admin.aspirasi*', 'Aspirasi Mahasiswa'],
        ['admin.articles', 'admin.articles*', 'Artikel Admin'],
        ['admin.events', 'admin.events*', 'Kelola Event'],
        ['admin.informasi', 'admin.informasi*', 'Kelola Informasi'],
        ['admin.content.index', 'admin.content.*', 'Kurikulum / Mata Kuliah', 'courses'],
        ['admin.content.index', 'admin.content.*', 'Denah Kampus', 'campuses'],
        ['admin.content.index', 'admin.content.*', 'Atribut Mahasiswa', 'attributes'],
        ['admin.modul', 'admin.modul*', 'Modul Perkuliahan'],
        ['admin.periods', 'admin.periods*', 'Periode Kepengurusan'],
        ['admin.members', 'admin.members*', 'Kelola Pengurus'],
    ];
@endphp

<div x-data="adminNavigation" class="sticky top-0 z-50 lg:static lg:shrink-0">
    <header class="flex h-14 items-center justify-between bg-slate-900 px-4 text-white lg:hidden">
        <p class="font-extrabold">Admin Unitas SI</p>
        <button x-ref="toggle" type="button" @click="show()" :aria-expanded="open.toString()" aria-controls="admin-drawer" aria-label="Buka menu admin"
                class="flex h-10 w-10 items-center justify-center rounded-lg focus-visible:ring-2 focus-visible:ring-[#334EAC]">
            <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </header>
    <aside class="hidden min-h-screen w-56 space-y-4 bg-slate-900 p-6 text-white lg:block">
        <p class="text-lg font-extrabold">Admin Unitas SI</p>
    <nav class="space-y-1 text-sm font-semibold" aria-label="Navigasi admin">
        @foreach ($links as $link)
        @php([$route, $pattern, $label] = $link)
        <a href="{{ route($route, isset($link[3]) ? ['kind'=>$link[3]] : []) }}" @if ((request()->routeIs($pattern) && (!isset($link[3]) || request()->route('kind')===$link[3]))) aria-current="page" @endif

           @class(['block rounded-lg px-3 py-2 focus-visible:ring-2 focus-visible:ring-[#334EAC]', 'bg-[#334EAC] text-white' => (request()->routeIs($pattern) && (!isset($link[3]) || request()->route('kind')===$link[3])), 'text-slate-300 hover:bg-slate-800 hover:text-white' => !(request()->routeIs($pattern) && (!isset($link[3]) || request()->route('kind')===$link[3]))])>
            {{ $label }}
        </a>
        @endforeach
        <a href="{{ url('/') }}"  class="block rounded-lg px-3 py-2 text-slate-300 hover:bg-slate-800 hover:text-white">Lihat website</a>
        <form action="{{ route('logout') }}" method="POST" class="mt-3 border-t border-slate-700 pt-3">
        @csrf
        <button type="submit" class="rounded-lg px-3 py-2 text-rose-200 hover:bg-slate-800">Keluar</button>
        </form>
    </nav>
    </aside>
    <dialog id="admin-drawer" x-ref="drawer" @cancel.prevent="close()" @click.self="close()"
            aria-labelledby="admin-drawer-title" class="fixed inset-y-0 left-0 right-auto m-0 h-dvh max-h-none w-72 max-w-[85vw] overflow-y-auto bg-slate-900 p-4 text-white backdrop:bg-slate-950/60">
        <div class="mb-4 flex items-center justify-between">
            <p id="admin-drawer-title" class="font-extrabold">Admin Unitas SI</p>
            <button type="button" @click="close()" aria-label="Tutup menu admin" class="h-10 w-10 rounded-lg focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                <svg aria-hidden="true" class="mx-auto h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
    <nav class="space-y-1 text-sm font-semibold" aria-label="Navigasi admin">
        @foreach ($links as $link)
        @php([$route, $pattern, $label] = $link)
        <a href="{{ route($route, isset($link[3]) ? ['kind'=>$link[3]] : []) }}" @if ((request()->routeIs($pattern) && (!isset($link[3]) || request()->route('kind')===$link[3]))) aria-current="page" @endif

           @class(['block rounded-lg px-3 py-2 focus-visible:ring-2 focus-visible:ring-[#334EAC]', 'bg-[#334EAC] text-white' => (request()->routeIs($pattern) && (!isset($link[3]) || request()->route('kind')===$link[3])), 'text-slate-300 hover:bg-slate-800 hover:text-white' => !(request()->routeIs($pattern) && (!isset($link[3]) || request()->route('kind')===$link[3]))])>
            {{ $label }}
        </a>
        @endforeach
        <a href="{{ url('/') }}"  class="block rounded-lg px-3 py-2 text-slate-300 hover:bg-slate-800 hover:text-white">Lihat website</a>
        <form action="{{ route('logout') }}" method="POST" class="mt-3 border-t border-slate-700 pt-3">
        @csrf
        <button type="submit" class="rounded-lg px-3 py-2 text-rose-200 hover:bg-slate-800">Keluar</button>
        </form>
    </nav>
    </dialog>
</div>
