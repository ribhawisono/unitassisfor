<x-admin-layout>
    <h1 class="text-2xl font-bold">Histori Aktivitas</h1>
    <p class="mt-2 text-sm text-slate-600">Catatan aktivitas bersifat permanen dan tidak dapat dihapus dari dashboard.</p>
    <form class="my-6 flex flex-wrap items-end gap-3">
        <label>Pencarian <input class="block rounded-lg border p-2" type="search" name="q" value="{{ request('q') }}" placeholder="Nama admin atau objek"></label>
        <label>Fitur / Menu <select name="module" class="block rounded-lg border p-2"><option value="">Semua fitur</option>
            @foreach($features as $module)<option @selected(request('module') === $module)>{{ $module }}</option>@endforeach
        </select></label>
        <label>Tindakan <select name="action" class="block rounded-lg border p-2"><option value="">Semua tindakan</option>
            @foreach($actions as $key => $label)<option value="{{ $key }}" @selected(request('action') === $key)>{{ $label }}</option>@endforeach
        </select></label>
        <button class="admin-primary">Terapkan</button>
        <a class="p-2 underline" href="{{ route('admin.activity-logs') }}">Reset filter</a>
    </form>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50"><tr>
                @foreach(['Waktu', 'Admin', 'Tindakan', 'Objek', 'Perangkat dan IP', 'Perubahan'] as $heading)<th class="p-3" scope="col">{{ $heading }}</th>@endforeach
            </tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr class="border-t align-top">
                    <td class="p-3">{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</td>
                    <td class="p-3">{{ $log->actor_name }} <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $log->actor_role }}</span></td>
                    <td class="p-3"><span class="rounded-full border border-sky-500/25 bg-sky-500/10 px-2.5 py-1 text-sky-300">{{ $actions[$log->action] ?? $log->action }}</span></td>
                    <td class="p-3">{{ $log->module }}<strong class="block">{{ $log->subject_label }}</strong></td>
                    <td class="p-3">{{ $log->device_info ?? '—' }}<br>{{ $log->ip_address ?? '—' }}</td>
                    <td class="p-3">
                        @if($log->changes)
                            <details><summary class="cursor-pointer text-[#334EAC]">Detail Perubahan</summary>
                                <dl>@foreach($log->changes as $field => $diff)
                                    <dt class="mt-2 font-bold">{{ $fieldLabels[$field] ?? str($field)->headline() }}</dt>
                                    @foreach(['old'=>'Sebelum','new'=>'Sesudah'] as $key => $caption)
                                        <dd class="break-words">{{ $caption }}: {{ $formatValue($diff[$key]) }}</dd>
                                    @endforeach
                                @endforeach</dl>
                            </details>
                        @else — @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-5">Tidak ada aktivitas yang sesuai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-admin-layout>
