<x-admin-layout>
    <x-slot:head>
    <title>Kelola Event - Admin Unitas SI</title>
    </x-slot:head>

            <h1 class="text-3xl font-black text-slate-900">Kelola Event & Kegiatan Unitas SI</h1>

            <!-- Form Tambah Event -->
            <div class="w-full max-w-5xl mx-auto bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4">
                <h2 class="text-base font-extrabold text-slate-800">Tambah Event Baru</h2>
                
                <form x-data="contentForm" @input="changed($event)" @change="changed($event)" @editor-dirty="dirty = true" @content-upload="uploads = Math.max(0, uploads + $event.detail)" @beforeunload.window="guardLeave($event)" @pageshow.window="submitting = false" @submit="handleSubmit($event)" action="{{ route('admin.events.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
            <p class="text-sm text-slate-600">Foto JPEG, JPG, PNG, atau WebP; maksimal 8 MB per berkas.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Nama Event *</label>
                            <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: AIMPACT 2026" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Kategori *</label>
                            <select name="category" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                                <option value="Seminar" @selected(old('category') === 'Seminar')>Seminar</option>
                                <option value="Keakraban" @selected(old('category') === 'Keakraban')>Keakraban</option>
                                <option value="Organisasi" @selected(old('category') === 'Organisasi')>Organisasi</option>
                                <option value="Kaderisasi" @selected(old('category') === 'Kaderisasi')>Kaderisasi</option>
                                <option value="Pengabdian" @selected(old('category') === 'Pengabdian')>Pengabdian</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Tanggal * (Format YYYY-MM-DD)</label>
                            <input type="date" name="date" value="{{ old('date') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Tampilan Tgl * (Misal: 28 Juni 2026)</label>
                            <input type="text" name="date_label" value="{{ old('date_label') }}" required placeholder="28 Juni 2026" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700">Ringkasan Singkat (Excerpt) *</label>
                        <input type="text" name="excerpt" value="{{ old('excerpt') }}" required placeholder="Seminar nasional seputar AI..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                    </div>

                    <div class="space-y-1">
                        <x-rich-editor :media="true" name="description" :value="''" label="Deskripsi kegiatan" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Gambar Cover (Opsional)</label>
                            <input type="file" name="cover_image" accept=".jpeg,.jpg,.png,.webp" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium">
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">ID atau tautan folder Google Drive (opsional)</label>
                            <input type="text" name="drive_folder_id" value="{{ old('drive_folder_id') }}" placeholder="Gunakan folder yang dapat dibuka publik" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>
                    </div>

                    <button :disabled="submitting || uploads > 0" :aria-busy="submitting || uploads > 0" type="submit" class="px-6 py-2.5 bg-[#334EAC] hover:bg-[#334EAC] text-white font-bold rounded-xl text-xs transition-all"><svg x-cloak x-show="submitting || uploads > 0" aria-hidden="true" class="inline-block mr-2 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a9 9 0 1 1-9 9"/></svg>
                        + Simpan Event
                    </button>
                </form>
            </div>

            <!-- Tabel Daftar Event -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs" tabindex="0" aria-label="Tabel events">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase">
                        <tr>
                            <th class="p-4">Nama Event</th>
                            <th class="p-4">Kategori</th>
                            <th class="p-4">Tanggal</th>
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
                                <td colspan="4" class="p-8 text-center text-slate-600 font-medium">Belum ada event.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
</x-admin-layout>
