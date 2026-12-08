<x-admin-layout>
    <x-slot:head>
    <title>Edit Artikel - Admin Unitas SI</title>
    </x-slot:head>

    <div class="max-w-5xl mx-auto bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-4">
            <div><h1>Edit Artikel Resmi</h1><p class="mt-1 text-sm text-slate-500">Perbarui isi artikel, foto, atau jadwal terbit.</p></div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.articles') }}" class="admin-secondary">&larr; Batal</a>
                <x-admin-web-preview-link route-name="blog.show" :parameter="$article->slug" :published="$article->isEffectivelyPublished()" edit />
            </div>
        </div>

        <form x-data="contentForm" data-content-draft @input="changed($event)" @change="changed($event)" @editor-dirty="dirty = true" @content-upload="uploads = Math.max(0, uploads + $event.detail)" @beforeunload.window="guardLeave($event)" @pageshow.window="submitting = false" @submit="handleSubmit($event)" action="{{ route('admin.articles.update', $article->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            <x-draft-recovery />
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

            @if ($article->status === 'archived')
                <p class="text-sm font-semibold">Diarsipkan</p>
            @else
            @php($publicationStatus = old('status', $article->status))
            <div x-data="{ publicationStatus: @js($publicationStatus) }" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="space-y-1">
                    <label for="status" class="text-xs font-bold text-slate-700">Status publikasi</label>
                    <select id="status" name="status" x-model="publicationStatus" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        <option value="published" @selected($publicationStatus === 'published')>Terbitkan Langsung</option>
                        <option value="draft" @selected($publicationStatus === 'draft')>Simpan sebagai Draft</option>
                        <option value="scheduled" @selected($publicationStatus === 'scheduled')>Jadwalkan Tayang</option>
                    </select>
                </div>
                <div x-show="publicationStatus === 'scheduled'" x-cloak class="space-y-1">
                    <label for="published_at" class="text-xs font-bold text-slate-700">Tanggal dan waktu tayang ({{ config('app.timezone') }})</label>
                    <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}" :required="publicationStatus === 'scheduled'" :disabled="publicationStatus !== 'scheduled'" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                </div>
            </div>
            @endif

            <button :disabled="submitting || uploads > 0" :aria-busy="submitting || uploads > 0" type="submit" class="admin-primary w-full"><svg x-cloak x-show="submitting || uploads > 0" aria-hidden="true" class="inline-block mr-2 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a9 9 0 1 1-9 9"/></svg>
                Simpan Perubahan Artikel &rarr;
            </button>
        </form>
    </div>
</x-admin-layout>
