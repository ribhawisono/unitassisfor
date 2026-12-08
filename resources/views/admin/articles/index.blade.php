<x-admin-layout>
    <x-slot:head>
    <title>Kelola Artikel - Admin Unitas SI</title>
    </x-slot:head>

            <div class="flex justify-between items-center">
                <div><h1>Artikel Mandiri Admin</h1><p class="mt-1 text-sm text-slate-500">Kelola draf, jadwal terbit, dan artikel yang sudah tayang.</p></div>
                <a href="{{ route('admin.articles.create') }}" class="admin-primary">+ Buat Artikel Baru</a>
            </div>

            <x-publication-filters kind="articles" />
            <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs" tabindex="0" aria-label="Tabel articles">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase">
                        <tr>
                            <th class="p-4">Judul Artikel</th>
                            <th class="p-4">Penulis</th>
                            <th class="p-4">Tanggal Dibuat</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($articles as $a)
                            <tr class="hover:bg-slate-50">
                                <td class="p-4 font-bold text-slate-900">{{ $a->title }}</td>
                                <td class="p-4 font-semibold text-slate-600">{{ $a->author_name }}</td>
                                <td class="p-4 text-slate-600">{{ $a->created_at->copy()->setTimezone('Asia/Jakarta')->format('d M Y, H:i \W\I\B') }}</td>
                                <td class="p-4">
                                    @if ($a->status === 'archived')
                                        <span class="whitespace-nowrap rounded-full border border-[#475569] bg-[#1E293B] px-2.5 py-1 font-bold text-[#CBD5E1]">Diarsipkan</span>
                                    @elseif ($a->isEffectivelyPublished())
                                        <span class="rounded-full bg-emerald-500/10 border border-emerald-500/25 px-2.5 py-1 font-bold text-emerald-300">Published</span>
                                    @elseif ($a->status === 'scheduled' && $a->published_at?->isFuture())
                                        <span class="whitespace-nowrap rounded-full bg-amber-500/10 border border-amber-500/25 px-2.5 py-1 font-bold text-amber-300">Scheduled ({{ $a->published_at->copy()->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB)</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 font-bold text-slate-700">Draft</span>
                                    @endif
                                </td>
                                <td class="p-4 text-right space-x-2">
                                    <x-publication-action kind="articles" :record="$a" />
                                    <x-admin-web-preview-link route-name="blog.show" :parameter="$a->slug" :published="$a->isEffectivelyPublished()" />
                                    <a href="{{ route('admin.articles.edit', $a->id) }}" class="admin-secondary">Edit</a>
                                    <x-admin-confirm-action :action="route('admin.articles.destroy', $a->id)"
                                        heading="Hapus Artikel" :item="$a->title"
                                        consequence="Artikel dan foto yang terkait akan dihapus. Tautan artikel tidak dapat dibuka lagi."
                                        class="rounded-lg bg-rose-600 text-xs text-white hover:bg-rose-700" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-600 font-medium">Belum ada artikel.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
{{ $articles->links() }}
</x-admin-layout>
