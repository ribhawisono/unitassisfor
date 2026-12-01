<x-admin-layout>
    <x-slot:head>
    <title>Kelola Event - Admin Unitas SI</title>
    </x-slot:head>

    <div x-data="{ creating: @js(old('title') !== null || $errors->any()) }" class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-black text-slate-900">Kelola Event & Kegiatan Unitas SI</h1>
            <button type="button" @click="creating = !creating; if (creating) $nextTick(() => $refs.createForm.scrollIntoView({ block: 'start' }))"
                    :aria-expanded="creating" aria-controls="create-record"
                    class="inline-flex min-h-11 items-center rounded-full bg-[#334EAC] px-5 py-2 text-sm font-bold text-white">
                + Tambah
            </button>
        </header>

            <!-- Tabel Daftar Event -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs" tabindex="0" aria-label="Tabel events">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase">
                        <tr>
                            <th class="p-4">Nama Event</th>
                            <th class="p-4">Kategori</th>
                            <th class="p-4">Tanggal Acara</th>
                            <th class="p-4">Tanggal Dibuat</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($events as $e)
                            <tr class="hover:bg-slate-50">
                                <td class="p-4 font-bold text-slate-900">{{ $e['title'] }}</td>
                                <td class="p-4">
                                    <span class="text-xs font-medium text-slate-500">{{ $e['category'] }}</span>
                                </td>
                                <td class="p-4 font-semibold text-slate-600">{{ $e['date_label'] }}</td>
                                <td class="p-4 text-slate-600">{{ $e->created_at?->copy()->setTimezone('Asia/Jakarta')->format('d M Y, H:i \W\I\B') ?? '—' }}</td>
                                <td class="p-4">
                                    @if ($e->isEffectivelyPublished())
                                        <span class="rounded-lg bg-emerald-100 px-2.5 py-1 font-bold text-emerald-800">Terbit</span>
                                    @elseif ($e->status === 'scheduled' && $e->published_at?->isFuture())
                                        <span class="whitespace-nowrap rounded-lg bg-amber-100 px-2.5 py-1 font-bold text-amber-800">Terjadwal ({{ $e->published_at->copy()->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB)</span>
                                    @else
                                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-bold text-slate-700">Draf</span>
                                    @endif
                                </td>
                                <td class="p-4 text-right space-x-2">
                                    <x-admin-web-preview-link route-name="events.show" :parameter="$e->slug" :published="$e->isEffectivelyPublished()" />
                                    <a href="{{ route('admin.events.edit', $e['id']) }}" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs">Edit</a>
                                    <x-admin-confirm-action :action="route('admin.events.destroy', $e['id'])"
                                        heading="Hapus Kegiatan" :item="$e->title"
                                        confirm="Hapus Kegiatan"
                                        consequence="Kegiatan akan hilang dari daftar publik dan tautan detailnya tidak dapat dibuka lagi."
                                        class="rounded-lg bg-rose-600 text-xs text-white hover:bg-rose-700" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-600 font-medium">Belum ada event.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        <div id="create-record" x-ref="createForm" x-show="creating" x-cloak class="scroll-mt-20">
            @include('admin.events.create')
        </div>
    </div>
</x-admin-layout>
