<x-admin-layout>
    <x-slot:head>
    <title>Kelola Informasi - Admin Unitas SI</title>
    </x-slot:head>

    <div x-data="{ creating: @js(old('title') !== null || $errors->any()) }" class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-black text-slate-900">Kelola Information Corner</h1>
            <button type="button" @click="creating = !creating; if (creating) $nextTick(() => $refs.createForm.scrollIntoView({ block: 'start' }))"
                    :aria-expanded="creating" aria-controls="create-record"
                    class="inline-flex min-h-11 items-center rounded-full bg-[#334EAC] px-5 py-2 text-sm font-bold text-white">
                + Tambah
            </button>
        </header>

            <!-- Tabel Daftar Informasi -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs" tabindex="0" aria-label="Tabel informasi">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase">
                        <tr>
                            <th class="p-4">Informasi</th>
                            <th class="p-4">Kategori</th>
                            <th class="p-4">Status</th>
                            <th class="p-4">Lampiran</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($informasi as $info)
                            <tr class="hover:bg-slate-50">
                                <td class="p-4">
                                    <div class="font-bold text-slate-900">{{ $info->title }}</div>
                                    <div class="text-[11px] text-slate-500 truncate max-w-md mt-0.5">{{ $info->excerpt }}</div>
                                </td>
                                <td class="p-4">
                                    <span class="text-xs font-medium text-slate-500">
                                        {{ $info->category }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    @php($published = $info->status === 'published' || ($info->status === 'scheduled' && $info->published_at?->lte(now())))
                                    <span @class(['rounded-full px-2.5 py-1 text-xs font-bold',
                                        'bg-emerald-100 text-emerald-800' => $published,
                                        'bg-amber-100 text-amber-800' => !$published && $info->status === 'scheduled',
                                        'bg-slate-100 text-slate-700' => $info->status === 'draft'])>
                                        {{ $published ? 'Terbit' : ($info->status === 'scheduled' ? 'Terjadwal' : 'Draf') }}
                                    </span>
                                    <span class="block mt-1 text-xs font-medium text-slate-500">{{ $info->is_active ? 'Homepage aktif' : 'Homepage nonaktif' }}</span>
                                </td>
                                <td class="p-4">
                                    @if($info->image_path)
                                        <a href="{{ \App\Services\SeoMetadata::image($info->image_path) }}" target="_blank" class="inline-flex items-center gap-1.5 text-[#334EAC] hover:text-[#334EAC] font-bold">
                                            <img src="{{ \App\Services\SeoMetadata::image($info->image_path) }}" alt="" class="w-8 h-8 rounded-lg object-cover border border-slate-200">
                                            <span>Lihat File</span>
                                        </a>
                                    @else
                                        <span class="text-slate-600 italic text-[11px]">-</span>
                                    @endif
                                </td>
                                <td class="p-4 text-right space-x-2 whitespace-nowrap">
                                    <x-admin-web-preview-link route-name="information.show" :parameter="$info->id" :published="$info->isEffectivelyPublished()" />
                                    <a href="{{ route('admin.informasi.edit', $info->id) }}" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs">
                                        Edit
                                    </a>
                                    <x-admin-confirm-action :action="route('admin.informasi.destroy', $info->id)"
                                        heading="Hapus Informasi" :item="$info->title"
                                        consequence="Informasi dan lampirannya akan dihapus dan tidak dapat dibuka lagi."
                                        class="rounded-lg bg-rose-600 text-xs text-white hover:bg-rose-700" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-600 font-medium">Belum ada data informasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        <div id="create-record" x-ref="createForm" x-show="creating" x-cloak class="scroll-mt-20">
            <!-- Form Tambah Informasi -->
            <div class="w-full max-w-5xl mx-auto bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4">
                <h2 class="text-base font-extrabold text-slate-800">Tambah Informasi Baru</h2>

                <form x-data="contentForm" data-content-draft @input="changed($event)" @change="changed($event)" @editor-dirty="dirty = true" @beforeunload.window="guardLeave($event)" @pageshow.window="submitting = false" @submit="handleSubmit($event)" action="{{ route('admin.informasi.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <x-draft-recovery />
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Judul Informasi *</label>
                            <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Jadwal Praktikum Lab Pemrograman Web" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Kategori *</label>
                            <select name="category" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                                <option value="Panduan KRS & Praktikum" @selected(old('category') === 'Panduan KRS & Praktikum')>Panduan KRS & Praktikum</option>
                                <option value="Biaya & Syarat Ujian" @selected(old('category') === 'Biaya & Syarat Ujian')>Biaya & Syarat Ujian</option>
                                <option value="Ensiklopedi Sisfor" @selected(old('category') === 'Ensiklopedi Sisfor')>Ensiklopedi Sisfor</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700">Ringkasan Singkat (Excerpt) *</label>
                        <input type="text" name="excerpt" value="{{ old('excerpt') }}" required placeholder="Ringkasan singkat untuk kartu preview..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                    </div>

                    <div class="space-y-1">
                        <x-rich-editor name="content" :value="''" label="Isi lengkap" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Lampiran Gambar (Opsional)</label>
                            <input type="file" name="image_path" accept=".jpg,.jpeg,.png,.webp" data-max-upload-bytes="2097152" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium">
                        </div>

                    </div>

                    <x-information-publication-fields />

                    <button type="submit" class="px-6 py-2.5 bg-[#334EAC] hover:bg-[#334EAC] text-white font-bold rounded-xl text-xs transition-all cursor-pointer">
                        + Simpan Informasi
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
