<x-admin-layout>
    <x-slot:head>
    <title>Kelola Artikel - Admin Unitas SI</title>
    </x-slot:head>

            <div class="flex justify-between items-center">
                <h1 class="text-3xl font-black text-slate-900">Artikel Mandiri Admin</h1>
                <a href="{{ route('admin.articles.create') }}" class="px-5 py-2.5 bg-[#334EAC] hover:bg-[#334EAC] text-white font-bold rounded-xl text-xs">+ Buat Artikel Baru</a>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs" tabindex="0" aria-label="Tabel articles">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase">
                        <tr>
                            <th class="p-4">Judul Artikel</th>
                            <th class="p-4">Penulis</th>
                            <th class="p-4">Tanggal Terbit</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($articles as $a)
                            <tr class="hover:bg-slate-50">
                                <td class="p-4 font-bold text-slate-900">{{ $a->title }}</td>
                                <td class="p-4 font-semibold text-slate-600">{{ $a->author_name }}</td>
                                <td class="p-4 text-slate-600">{{ $a->created_at->format('d M Y') }}</td>
                                <td class="p-4 text-right space-x-2">
                                    <a href="/blog/{{ $a->slug }}" target="_blank" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg text-xs">Lihat &rarr;</a>
                                    <a href="{{ route('admin.articles.edit', $a->id) }}" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs">Edit</a>
                                    <form action="{{ route('admin.articles.destroy', $a->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus artikel ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg text-xs">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center text-slate-600 font-medium">Belum ada artikel terbit.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
{{ $articles->links() }}
</x-admin-layout>
