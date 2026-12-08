@php
    $links = [
        ['admin.dashboard', 'admin.dashboard*', 'Dashboard'],
        ['admin.activity-logs', 'admin.activity-logs', 'Histori Aktivitas'],
        ['admin.settings', 'admin.settings*', 'Pengaturan Website'],
        ['admin.academic.schedules', 'admin.academic.*', 'Jadwal Akademik', 'schedules'],
        ['admin.academic.index', 'admin.academic.*', 'Kalender Akademik', 'timelines'],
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
        ['admin.panduan', 'admin.panduan', 'Panduan Admin'],
        ['admin.exams', 'admin.exams*', 'Jadwal Ujian'],
    ];
    $groups = [
        'Utama' => [0, 1, 2],
        'Akademik & Perkuliahan' => [3, 18, 4, 11, 14, 13, 5],
        'Organisasi' => [16, 15],
        'Publikasi & Kampus' => [10, 8, 6, 9, 7, 12],
    ];
    $isActive = function ($link) {
        if (!request()->routeIs($link[1])) return false;
        if (!isset($link[3])) return true;
        $kind = request()->route('kind');
        return $kind === $link[3]
            || ($link[3] === 'schedules' && request()->routeIs('admin.academic.schedules', 'admin.academic.workspace.*'))
            || ($link[3] === 'campuses' && $kind === 'facilities')
            || ($link[3] === 'attributes' && in_array($kind, ['steps', 'attribute-faqs']));
    };
@endphp

<div x-data="adminNavigation" class="sticky top-0 z-50 lg:static lg:shrink-0">
    <header class="flex h-14 items-center justify-between border-b border-[#1E293B] bg-[#0F172A] px-4 text-[#F1F5F9] lg:hidden">
        <p class="font-extrabold">Admin Unitas SI</p>
        <button x-ref="toggle" type="button" @click="show()" :aria-expanded="open.toString()" aria-controls="admin-drawer" aria-label="Buka menu admin"
                class="flex h-10 w-10 items-center justify-center rounded-lg focus-visible:ring-2 focus-visible:ring-[#4F6EE0]">
            <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </header>
    <aside class="hidden sticky top-0 h-dvh w-72 flex-col gap-4 overflow-y-auto border-r border-[#1E293B] bg-[#0F172A] p-4 text-[#F1F5F9] lg:flex">
        <p class="text-lg font-extrabold">Admin Unitas SI</p>
    @include('partials.admin-navigation', ['placement' => 'desktop'])
    </aside>
    <dialog id="admin-drawer" x-ref="drawer" @cancel.prevent="close()" @click.self="close()"
            aria-labelledby="admin-drawer-title" class="fixed inset-y-0 left-0 right-auto m-0 h-dvh max-h-none w-72 max-w-[85vw] overflow-y-auto border-r border-[#1E293B] bg-[#0F172A] p-4 text-[#F1F5F9] backdrop:bg-slate-950/60">
        <div class="flex min-h-full min-w-0 flex-col">
        <div class="mb-4 flex items-center justify-between">
            <p id="admin-drawer-title" class="font-extrabold">Admin Unitas SI</p>
            <button type="button" @click="close()" aria-label="Tutup menu admin" class="h-10 w-10 rounded-lg focus-visible:ring-2 focus-visible:ring-[#4F6EE0]">
                <svg aria-hidden="true" class="mx-auto h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
    @include('partials.admin-navigation', ['placement' => 'mobile'])
        </div>
    </dialog>
</div>
