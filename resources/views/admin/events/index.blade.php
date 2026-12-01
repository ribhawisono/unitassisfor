<x-admin-layout>
    <x-slot:head>
    <title>Kelola Event - Admin Unitas SI</title>
    </x-slot:head>

            <h1 class="text-3xl font-black text-slate-900">Kelola Event & Kegiatan Unitas SI</h1>

            @include('admin.events.create')

            <!-- Tabel Daftar Event -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs" tabindex="0" aria-label="Tabel events">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase">
                        <tr>
                            <th class="p-4">Nama Event</th>
                            <th class="p-4">Kategori</th>
                            <th class="p-4">Tanggal</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($events as $e)
                            <tr class="hover:bg-slate-50">
                                <td class="p-4 font-bold text-slate-900">{{ $e['title'] }}</td>
                                <td class="p-4">
                                    <span class="px-2.5 py-1 bg-[#334EAC]/10 text-[#334EAC] rounded-lg text-[10px] font-extrabold uppercase">{{ $e['category'] }}</span>
                                </td>
                                <td class="p-4 font-semibold text-slate-600">{{ $e['date_label'] }}</td>
                                <td class="p-4">
                                    @switch($e['status'])
                                        @case('draft')
                                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-bold text-slate-700">Draft</span>
                                            @break
                                        @case('scheduled')
                                            <span class="rounded-lg bg-amber-100 px-2.5 py-1 font-bold text-amber-800">Scheduled</span>
                                            <span class="mt-1 block whitespace-nowrap text-slate-600">{{ $e['published_at']?->format('d M Y H:i') }}</span>
                                            @break
                                        @default
                                            <span class="rounded-lg bg-emerald-100 px-2.5 py-1 font-bold text-emerald-800">Published</span>
                                    @endswitch
                                </td>
                                <td class="p-4 text-right space-x-2">
                                    <a href="/events/{{ $e['slug'] }}" target="_blank" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg text-xs">Lihat &rarr;</a>
                                    <a href="{{ route('admin.events.edit', $e['id']) }}" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs">Edit</a>
                                    <form action="{{ route('admin.events.destroy', $e['id']) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus event ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg text-xs">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-600 font-medium">Belum ada event.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
</x-admin-layout>
