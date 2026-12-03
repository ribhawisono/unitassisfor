<x-admin-layout>
    <h1 class="text-2xl font-bold mb-6">Dashboard</h1>
    <section aria-labelledby="handover-status" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="handover-status" class="font-bold text-slate-900">Status Sistem dan Serah Terima</h2>
            <a href="{{ route('admin.panduan') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold text-[#334EAC] hover:bg-slate-50">Buka Panduan Admin</a>
        </div>
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <dt class="text-slate-600">Periode Kepengurusan Aktif</dt>
                <dd @class(['mt-1 break-words font-semibold', 'text-amber-800' => !$activePeriod])>
                    {{ $activePeriod ? ($activePeriod->name ?: $activePeriod->label) : 'Belum ada periode aktif.' }}
                </dd>
            </div>
            <div>
                <dt class="text-slate-600">Penyimpanan Media</dt>
                <dd class="mt-1 font-semibold {{ $mediaReady ? 'text-emerald-800' : 'text-amber-800' }}">{{ $mediaReady ? 'Direktori media dapat dibaca dan ditulis' : 'Periksa izin direktori media' }}</dd>
            </div>
            <div>
                <dt class="text-slate-600">PHP GD</dt>
                <dd class="mt-1 font-semibold {{ $gdAvailable ? 'text-emerald-800' : 'text-amber-800' }}">{{ $gdAvailable ? 'GD tersedia' : 'GD belum tersedia' }}</dd>
            </div>
            <div>
                <dt class="text-slate-600">Konten Menunggu Tayang</dt>
                <dd class="mt-1 font-semibold">{{ $unpublished }} konten (Draft dan Scheduled)</dd>
            </div>
        </dl>
    </section>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <section class="rounded-xl border border-[#334EAC] bg-white p-5"><h2 class="text-sm text-slate-600">Pengunjung Unik Hari Ini</h2><p class="text-3xl font-bold text-[#334EAC] mt-3">{{ $traffic['today'] }}</p><p class="text-xs text-slate-500 mt-2">Orang/perangkat berbeda hari ini (1 orang buka berkali-kali tetap dihitung 1)</p></section>
        <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-sm text-slate-600">Total Pageviews ({{ $traffic['label'] }})</h2><p class="text-3xl font-bold mt-3">{{ $traffic['total'] }}</p><p class="text-xs text-slate-500 mt-2">{{ $traffic['unique'] }} identitas pengunjung harian</p></section>
        <a href="{{ route('admin.submissions', ['status'=>'pending']) }}" class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-sm text-slate-600">Artikel Pending Kurasi</h2><p class="text-3xl font-bold mt-3">{{ $pendingCount }}</p><p class="text-sm text-[#334EAC] mt-2">Tinjau artikel</p></a>
        <a href="{{ route('admin.aspirasi') }}" class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-sm text-slate-600">Aspirasi Masuk</h2><p id="aspirasi-count" class="text-3xl font-bold mt-3">{{ $aspirasiCount }}</p><p class="text-sm text-[#334EAC] mt-2">Total Aspirasi · Buka kotak masuk</p></a>
    </div>
    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-4 sm:p-6 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-4"><h2 class="font-bold">Tren Kunjungan Website</h2><nav aria-label="Rentang statistik" class="flex flex-wrap gap-1">
            @foreach($traffic['ranges'] as $key=>$label)<a href="{{ request()->fullUrlWithQuery(['range'=>$key]) }}" @if($key === $traffic['range']) aria-current="true" @endif class="rounded-full px-3 py-2 text-xs {{ $key === $traffic['range'] ? 'bg-[#334EAC] text-white' : 'bg-slate-50 text-slate-600' }}">{{ $label }}</a>@endforeach
        </nav></div>
        @if($traffic['total'] === 0)<div class="h-48 flex items-center justify-center text-sm text-slate-500 text-center">Belum ada kunjungan pada rentang ini.</div>
        @else
        @php
            $maximum = max(1, collect($traffic['buckets'])->max('total'));
        @endphp
        <div class="flex items-end gap-1 h-48 mt-6" role="img" aria-label="Grafik jumlah kunjungan">
            @foreach($traffic['buckets'] as $bucket)<div class="flex-1 min-w-0 rounded-t bg-[#334EAC]" style="height: {{ max(1, $bucket['total'] / $maximum * 100) }}%" title="{{ $bucket['label'] }}: {{ $bucket['total'] }} kunjungan"><span class="sr-only">{{ $bucket['label'] }}: {{ $bucket['total'] }}</span></div>@endforeach
        </div>
        @endif
        <div class="flex justify-between text-xs text-slate-500 border-t border-slate-200 pt-3"><span>{{ $traffic['start']->format('d M Y') }}</span><span>{{ $traffic['start']->copy()->addDays((int) $traffic['start']->diffInDays($traffic['end']) / 2)->format('d M') }}</span><span>{{ $traffic['end']->format('d M Y') }}</span></div>
    </section>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
        @php
            $pathLabels = ['/'=>'Beranda (/)', '/struktur'=>'Struktur (/struktur)', '/about/struktural'=>'Struktur (/about/struktural)', '/jadwal'=>'Jadwal Kuliah (/jadwal)', '/event'=>'Event (/event)', '/events'=>'Event (/events)', '/informasi'=>'Informasi (/informasi)', '/modul'=>'Modul Akademik (/modul)'];
        @endphp
        @foreach(['paths'=>'Top 5 Halaman Terpopuler','locations'=>'Lokasi Pengunjung Teratas'] as $kind=>$heading)
        <section class="bg-white border border-slate-200 rounded-xl p-5 min-w-0"><h2 class="font-bold mb-4">{{ $heading }}</h2><div class="overflow-x-auto">
            @forelse($traffic[$kind] as $row)<div class="mb-4"><div class="flex justify-between gap-3 text-sm"><span class="break-all">{{ $kind === 'paths' ? ($pathLabels[$row->path] ?? $row->path) : $row->location }}</span><span class="shrink-0">{{ $row->total }} · {{ round($row->total / max(1,$traffic['total']) * 100, 1) }}%</span></div><div class="mt-2 h-1.5 bg-slate-50 rounded"><div class="h-full bg-[#334EAC]/15 rounded" style="width: {{ $row->total / max(1,$traffic['total']) * 100 }}%"></div></div></div>
            @empty<p class="text-sm text-slate-500">Data akan muncul setelah ada kunjungan.</p>@endforelse
        </div></section>
        @endforeach
    </div>
    <section class="mt-6 flex flex-wrap gap-6 rounded-xl bg-slate-50 border border-slate-200 p-5 text-sm text-slate-600">
        <p>Periode Akademik Aktif <strong class="block text-slate-900">{{ $activeTerm ? $activeTerm->academic_year.' · '.$activeTerm->term : '—' }}</strong></p>
        <p>Total Pengurus Aktif <strong class="block text-slate-900">{{ $activeMembers }}</strong></p>
    </section>
    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex justify-between gap-3"><h2 class="font-bold">Aktivitas Admin Terbaru</h2>
            <a class="text-[#334EAC] underline" href="{{ route('admin.activity-logs') }}">Lihat Semua</a></div>
        <ul class="divide-y">@forelse ($recentActivity as $log)
            <li class="py-2 text-sm">{{ $log->actor_name }} · {{ \App\Models\AdminActivityLog::ACTIONS[$log->action] ?? $log->action }} · {{ $log->subject_label }}
                <time class="block text-slate-600">{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</time></li>
        @empty<li class="py-2 text-sm">Belum ada aktivitas admin.</li>@endforelse</ul>
    </section>
</x-admin-layout>
