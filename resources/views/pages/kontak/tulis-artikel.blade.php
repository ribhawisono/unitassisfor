<x-site-layout inline-scroll-to-top body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <title>Kirim Karya Artikel - Unitas Sistem Informasi</title>
    </x-slot:head>


    <x-navbar :mobile-sticky="false" />

    <main class="flex-1 py-12 px-6 max-w-4xl mx-auto w-full space-y-8">
        
        <div class="bg-white rounded-2xl p-5 sm:p-8 border border-slate-200 shadow-xs space-y-8">
            
            <div class="text-center space-y-3 border-b border-slate-100 pb-6">
                <h1 class="text-3xl md:text-4xl font-black text-slate-900 tracking-tight">
                    Tulis & Kirim Artikelmu
                </h1>
                <p class="text-slate-500 text-xs md:text-sm max-w-lg mx-auto font-medium leading-relaxed">
                    Kirim opini, tutorial, atau cerita kegiatanmu. Pengurus akan meninjau tulisan sebelum menerbitkannya di Blog Unitas SI.
                </p>
            </div>

            <!-- Flash Alert Sukses -->
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold rounded-2xl text-center">
                    <svg  aria-hidden="true" class="inline-block h-6 w-6 shrink-0 align-middle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg> {{ session('success') }}
                    <div class="mt-3 flex flex-wrap justify-center gap-4">
                        <a class="underline focus-visible:ring-2 focus-visible:ring-[#334EAC]" href="{{ route('blog.index') }}">Lihat blog</a>
                        <a class="underline focus-visible:ring-2 focus-visible:ring-[#334EAC]" href="{{ route('artikel.create') }}#article-form">Kirim tulisan lain</a>
                    </div>
                </div>
            @endif

            <!-- Flash Alert Error Global -->
            @if($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold rounded-2xl space-y-1">
                    <p class="font-extrabold">Gagal Mengirim Artikel:</p>
                    <ul class="list-disc list-inside font-medium">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form x-data="contentForm" @input="changed($event)" @change="changed($event)" @editor-dirty="dirty = true" @content-upload="uploads = Math.max(0, uploads + $event.detail)" @beforeunload.window="guardLeave($event)" @pageshow.window="submitting = false" @submit="handleSubmit($event)" id="article-form" action="{{ route('artikel.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="author_name" class="text-xs font-bold text-slate-700">Nama Penulis *</label>
                        <input type="text" id="author_name" name="author_name" value="{{ old('author_name') }}" required placeholder="Nama lengkap kamu" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#334EAC]">
                        @error('author_name')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="author_npm" class="text-xs font-bold text-slate-700">NPM SI Unindra *</label>
                        <input type="text" id="author_npm" name="author_npm" value="{{ old('author_npm') }}" required placeholder="Contoh: 202433500123" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#334EAC]">
                        @error('author_npm')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="title" class="text-xs font-bold text-slate-700">Judul Artikel *</label>
                    <input type="text" id="title" name="title" value="{{ old('title') }}" required placeholder="Contoh: Mengembangkan Sistem Informasi Modern" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#334EAC]">
                        @error('title')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-1.5">
                    <label for="excerpt" class="text-xs font-bold text-slate-700">Ringkasan Singkat (Excerpt)</label>
                    <input type="text" id="excerpt" name="excerpt" value="{{ old('excerpt') }}" placeholder="Ringkasan 1-2 kalimat untuk preview card..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#334EAC]">
                        @error('excerpt')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <x-rich-editor name="content" id="submission-content" label="Isi artikel / draf tulisan" :public="true" />

                <p class="text-sm text-slate-600">JPG, PNG, atau WebP. Maksimal 8 MB per foto</p>
                <!-- 3 Slot Upload Gambar -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-slate-100 pt-6">
                    <div class="space-y-1.5">
                        <label for="photo_primary" class="text-xs font-bold text-slate-700">Foto Utama (Header) *</label>
                        <input x-data="{ filename: '' }" @change="filename = $event.target.files[0]?.name || ''; $el.parentElement.querySelector('[aria-live]').textContent = filename" type="file" id="photo_primary" name="photo_primary" required accept=".jpg,.jpeg,.png,.webp" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium text-slate-700 focus:outline-none">
                        @error('photo_primary')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
                        <p aria-live="polite" class="break-all text-sm text-slate-600"></p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="photo_secondary" class="text-xs font-bold text-slate-700">Foto Tengah (Opsional)</label>
                        <input x-data="{ filename: '' }" @change="filename = $event.target.files[0]?.name || ''; $el.parentElement.querySelector('[aria-live]').textContent = filename" type="file" id="photo_secondary" name="photo_secondary" accept=".jpg,.jpeg,.png,.webp" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium text-slate-700 focus:outline-none">
                        @error('photo_secondary')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
                        <p aria-live="polite" class="break-all text-sm text-slate-600"></p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="photo_extra" class="text-xs font-bold text-slate-700">Foto Tambahan (Opsional)</label>
                        <input x-data="{ filename: '' }" @change="filename = $event.target.files[0]?.name || ''; $el.parentElement.querySelector('[aria-live]').textContent = filename" type="file" id="photo_extra" name="photo_extra" accept=".jpg,.jpeg,.png,.webp" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium text-slate-700 focus:outline-none">
                        @error('photo_extra')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
                        <p aria-live="polite" class="break-all text-sm text-slate-600"></p>
                    </div>
                </div>

                <button :disabled="submitting || uploads > 0" :aria-busy="submitting || uploads > 0" type="submit" class="w-full py-3.5 rounded-full bg-[#334EAC] hover:bg-[#334EAC] text-white font-extrabold text-sm transition-all shadow-md"><svg x-cloak x-show="submitting || uploads > 0" aria-hidden="true" class="inline-block mr-2 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a9 9 0 1 1-9 9"/></svg>
                    Kirim artikel
                </button>
            </form>

        </div>

    </main>

    <x-footer />
</x-site-layout>
