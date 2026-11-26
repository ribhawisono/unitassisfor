<x-admin-layout>
    <x-slot:head>
    <title>Buat Artikel Baru - Admin Unitas SI</title>
    </x-slot:head>

    <div class="max-w-3xl mx-auto bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
        <div class="flex justify-between items-center border-b pb-4">
            <h1 class="text-xl font-black text-slate-900">Posting Artikel Resmi Baru</h1>
            <a href="{{ route('admin.articles') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">&larr; Batal</a>
        </div>

        <form action="{{ route('admin.articles.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Judul Artikel *</label>
                <input type="text" name="title" value="{{ old('title') }}" required class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-xs font-bold">
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Nama Penulis / Redaksi *</label>
                <input type="text" name="author_name" value="{{ old('author_name', 'Admin Unitas SI') }}" required class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-xs font-bold">
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Isi Konten *</label>
                <textarea name="content" rows="8" required class="w-full bg-slate-50 border rounded-xl p-4 text-xs font-medium">{{ old('content') }}</textarea>
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Foto Utama (Header) *</label>
                <input type="file" name="photo_primary" required accept="image/*" class="w-full bg-slate-50 border rounded-xl p-2 text-xs">
            </div>

            <button type="submit" class="w-full py-3 bg-[#334EAC] hover:bg-[#334EAC] text-white font-bold rounded-xl text-xs">
                Terbitkan Artikel Resmi &rarr;
            </button>
        </form>
    </div>
</x-admin-layout>
