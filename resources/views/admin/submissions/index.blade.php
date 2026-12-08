<x-admin-layout>
    <x-slot:head>
    <title>Kurasi Artikel - Admin Unitas SI</title>
    </x-slot:head>

            <div><h1>Kurasi Artikel Mahasiswa</h1><p class="mt-1 text-sm text-slate-500">Tinjau isi kiriman mahasiswa sebelum menerbitkannya di blog.</p></div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs" tabindex="0" aria-label="Tabel submissions">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase">
                        <tr>
                            <th class="p-4">Penulis / NPM</th>
                            <th class="p-4">Judul</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($submissions as $sub)
                            <tr class="hover:bg-slate-50">
                                <td class="p-4 font-bold">
                                    {{ $sub->author_name }}<br>
                                    <span class="text-slate-600 font-normal">{{ $sub->author_npm }}</span>
                                </td>
                                <td class="p-4 font-bold text-slate-800">{{ $sub->title }}</td>
                                <td class="p-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase
                                        {{ $sub->status === 'approved' ? 'border border-emerald-500/25 bg-emerald-500/10 text-emerald-300' : ($sub->status === 'rejected' ? 'border border-rose-500/25 bg-rose-500/10 text-rose-300' : 'border border-amber-500/25 bg-amber-500/10 text-amber-300') }}">
                                        {{ $sub->status }}
                                    </span>
                                </td>
                                <td class="p-4 text-right space-x-2">
                                    <a href="{{ route('admin.submissions.show', $sub->id) }}" class="admin-primary">Review Isi &rarr;</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center text-slate-600 font-medium">@if (request('status'))
                                    Tidak ada kiriman pada status ini.
                                    <a href="{{ route('admin.submissions') }}" class="block mt-2 text-[#334EAC] underline">Lihat semua kiriman</a>
                                @else
                                    Belum ada kiriman artikel.
                                @endif</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
</x-admin-layout>
