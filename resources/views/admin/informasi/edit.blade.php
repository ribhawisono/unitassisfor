<x-admin-layout>
    <x-slot:head>
    <title>Edit Informasi - Admin Unitas SI</title>
    </x-slot:head>

    <div class="max-w-5xl mx-auto bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-4">
            <h1 class="text-xl font-black text-slate-900">Edit Data Informasi</h1>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.informasi') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">&larr; Batal</a>
                <x-admin-web-preview-link route-name="information.show" :parameter="$info->id" :published="$info->isEffectivelyPublished()" edit />
            </div>
        </div>

        <form x-data="contentForm" data-content-draft @input="changed($event)" @change="changed($event)" @editor-dirty="dirty = true" @beforeunload.window="guardLeave($event)" @pageshow.window="submitting = false" @submit="handleSubmit($event)" action="{{ route('admin.informasi.update', $info->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            <x-draft-recovery />
            @csrf
            @method('PUT')

            <x-information-publication-fields :info="$info" />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Judul Informasi *</label>
                    <input type="text" name="title" value="{{ old('title', $info->title) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Kategori *</label>
                    <select name="category" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        @foreach(['Panduan KRS & Praktikum', 'Biaya & Syarat Ujian', 'Ensiklopedi Sisfor'] as $cat)
                            <option value="{{ $cat }}" @selected(old('category', $info->category) == $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Ringkasan Singkat (Excerpt) *</label>
                <input type="text" name="excerpt" value="{{ old('excerpt', $info->excerpt) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
            </div>

            <div class="space-y-1">
                <x-rich-editor name="content" :value="$info->content" label="Isi lengkap" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Ganti Lampiran Gambar (Kosongkan jika tidak diubah)</label>
                    <input type="file" name="image_path" accept=".jpg,.jpeg,.png,.webp" data-max-upload-bytes="2097152" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium">
                    @if($info->image_path)
                        <p class="text-[11px] text-slate-500 mt-1">
                            File saat ini: <a href="{{ asset('storage/' . $info->image_path) }}" target="_blank" class="text-[#334EAC] underline font-bold">Lihat Lampiran</a>
                        </p>
                    @endif
                </div>

                <div class="pt-4 flex items-center space-x-3">
                    <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $info->is_active)) class="w-4 h-4 text-[#334EAC] rounded border-slate-300 focus:ring-[#334EAC]">
                    <label for="is_active" class="text-xs font-bold text-slate-700 cursor-pointer">
                        Tampilkan di Homepage (Status Aktif)
                    </label>
                </div>
            </div>

            <button type="submit" class="w-full py-3 bg-[#334EAC] hover:bg-[#334EAC] text-white font-bold rounded-xl text-xs transition-all cursor-pointer">
                Simpan Perubahan Informasi &rarr;
            </button>
        </form>
    </div>
</x-admin-layout>
