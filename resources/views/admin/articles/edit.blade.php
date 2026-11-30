<x-admin-layout>
    <x-slot:head>
    <title>Edit Artikel - Admin Unitas SI</title>
    </x-slot:head>

    <div class="max-w-5xl mx-auto bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
        <div class="flex justify-between items-center border-b pb-4">
            <h1 class="text-xl font-black text-slate-900">Edit Artikel Resmi</h1>
            <a href="{{ route('admin.articles') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">&larr; Batal</a>
        </div>

        <form x-data="contentForm" @input="changed($event)" @change="changed($event)" @editor-dirty="dirty = true" @content-upload="uploads = Math.max(0, uploads + $event.detail)" @beforeunload.window="guardLeave($event)" @pageshow.window="submitting = false" @submit="handleSubmit($event)" action="{{ route('admin.articles.update', $article->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <p class="text-sm text-slate-600">Foto JPEG, JPG, PNG, atau WebP; maksimal 8 MB per berkas.</p>
            @method('PUT')

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Judul Artikel *</label>
                <input type="text" name="title" value="{{ old('title', $article->title) }}" required class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-xs font-bold">
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Nama Penulis / Redaksi *</label>
                <input type="text" name="author_name" value="{{ old('author_name', $article->author_name) }}" required class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-xs font-bold">
            </div>

            <div class="space-y-1">
                <x-rich-editor :media="true" name="content" :value="$article->content" label="Isi lengkap" />
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Ganti Foto Utama (Kosongkan jika tidak diubah)</label>
                <input type="file" name="photo_primary" accept=".jpeg,.jpg,.png,.webp" class="w-full bg-slate-50 border rounded-xl p-2 text-xs">
            </div>

            <button :disabled="submitting || uploads > 0" :aria-busy="submitting || uploads > 0" type="submit" class="w-full py-3 bg-[#334EAC] hover:bg-[#334EAC] text-white font-bold rounded-xl text-xs"><svg x-cloak x-show="submitting || uploads > 0" aria-hidden="true" class="inline-block mr-2 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a9 9 0 1 1-9 9"/></svg>
                Simpan Perubahan Artikel &rarr;
            </button>
        </form>
    </div>
</x-admin-layout>
