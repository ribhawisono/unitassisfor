<x-admin-layout>
    <x-slot:head>
    <title>Edit Event - Admin Unitas SI</title>
    </x-slot:head>

    <div class="max-w-5xl mx-auto bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-4">
            <div><h1>Edit Data Event</h1><p class="mt-1 text-sm text-slate-500">Perbarui rincian kegiatan dan informasi pelaksanaannya.</p></div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.events') }}" class="admin-secondary">&larr; Batal</a>
                <x-admin-web-preview-link route-name="events.show" :parameter="$event->slug" :published="$event->isEffectivelyPublished()" edit />
            </div>
        </div>

        <form x-data="contentForm" data-content-draft @input="changed($event)" @change="changed($event)" @editor-dirty="dirty = true" @content-upload="uploads = Math.max(0, uploads + $event.detail)" @beforeunload.window="guardLeave($event)" @pageshow.window="submitting = false" @submit="handleSubmit($event)" action="{{ route('admin.events.update', $event['id']) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            <x-draft-recovery />
            @csrf
            <p class="text-sm text-slate-600">Foto JPEG, JPG, PNG, atau WebP; maksimal 8 MB per berkas.</p>
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Nama Event *</label>
                    <input type="text" name="title" value="{{ old('title', $event['title']) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Kategori *</label>
                    <select name="category" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        @foreach(['Seminar', 'Keakraban', 'Organisasi', 'Kaderisasi', 'Pengabdian'] as $cat)
                            <option value="{{ $cat }}" @selected(old('category', $event['category']) == $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Tanggal *</label>
                    <input type="date" name="date" value="{{ old('date', $event['date']) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Tampilan Tgl * (Misal: 28 Juni 2026)</label>
                    <input type="text" name="date_label" value="{{ old('date_label', $event['date_label']) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                </div>
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Ringkasan Singkat (Excerpt) *</label>
                <input type="text" name="excerpt" value="{{ old('excerpt', $event['excerpt']) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
            </div>

            <div class="space-y-1">
                <x-rich-editor :media="true" name="description" :value="$event['description']" label="Deskripsi kegiatan" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Ganti Cover Image (Kosongkan jika tidak diubah)</label>
                    <input type="file" name="cover_image" accept=".jpeg,.jpg,.png,.webp" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium">
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">ID atau tautan folder Google Drive</label>
                    <input type="text" name="drive_folder_id" value="{{ old('drive_folder_id', $event['drive_folder_id'] ?? '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                </div>
            </div>

            @if ($event->status === 'archived')
                <p class="text-sm font-semibold">Diarsipkan</p>
            @else
            @php($publicationStatus = old('status', $event['status']))
            <div x-data="{ publicationStatus: @js($publicationStatus) }" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="space-y-1">
                    <label for="status" class="text-xs font-bold text-slate-700">Status publikasi</label>
                    <select id="status" name="status" x-model="publicationStatus" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        <option value="published" @selected($publicationStatus === 'published')>Terbit</option>
                        <option value="draft" @selected($publicationStatus === 'draft')>Draf</option>
                        <option value="scheduled" @selected($publicationStatus === 'scheduled')>Terjadwal</option>
                    </select>
                </div>
                <div x-show="publicationStatus === 'scheduled'" x-cloak class="space-y-1">
                    <label for="published_at" class="text-xs font-bold text-slate-700">Tanggal dan waktu tayang ({{ config('app.timezone') }})</label>
                    <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $event['published_at']?->format('Y-m-d\TH:i')) }}" :required="publicationStatus === 'scheduled'" :disabled="publicationStatus !== 'scheduled'" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                </div>
            </div>
            @endif

            <button :disabled="submitting || uploads > 0" :aria-busy="submitting || uploads > 0" type="submit" class="admin-primary w-full"><svg x-cloak x-show="submitting || uploads > 0" aria-hidden="true" class="inline-block mr-2 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a9 9 0 1 1-9 9"/></svg>
                Simpan Perubahan Event &rarr;
            </button>
        </form>
    </div>
</x-admin-layout>
