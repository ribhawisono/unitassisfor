<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Suara Mahasiswa - Unitas Sistem Informasi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style> body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; } </style>
</head>
<body class="w-full min-h-screen bg-slate-50 text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">

    <x-navbar />

    <main class="flex-1 py-12 px-6 max-w-4xl mx-auto w-full space-y-8">
        
        <div class="bg-white rounded-3xl p-8 md:p-12 border border-slate-200 shadow-xs space-y-8">
            
            <div class="text-center space-y-3 border-b border-slate-100 pb-6">
                <h1 class="text-3xl md:text-4xl font-black text-slate-900 tracking-tight">
                    Suara Mahasiswa
                </h1>
                <p class="text-slate-500 text-xs md:text-sm max-w-lg mx-auto font-medium leading-relaxed">
                    Sampaikan kritik, saran, ide, atau keluhan kamu. Pesan ini akan dikelola langsung oleh pengurus Unitas Sistem Informasi.
                </p>
            </div>

            @if (session('success'))
                <p role="status" class="rounded-xl border border-green-200 bg-green-50 p-4 font-semibold text-green-900">{{ session('success') }}</p>
            @endif
            @if (session('aspirasi_error'))
                <p role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    {{ session('aspirasi_error') }}
                </p>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-bold">Aspirasi belum terkirim. Periksa isian berikut.</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('aspirasi.store', absolute: false) }}" class="space-y-6">
                @csrf
                <div>
                    <input type="hidden" name="anonymous" value="0">
                    <input type="checkbox" id="anonymous" name="anonymous" value="1" @checked((string) old('anonymous') === '1')
                           @error('anonymous') aria-invalid="true" aria-describedby="anonymous-error" @enderror>
                    <label for="anonymous">Kirim secara anonim</label>
                    @error('anonymous')
                        <p id="anonymous-error" class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="aspirasi-name" class="text-xs font-bold text-slate-700">Nama (wajib jika tidak anonim)</label>
                        <input id="aspirasi-name" name="name" value="{{ old('name') }}" maxlength="255"
                            @error('name') aria-invalid="true" aria-describedby="aspirasi-name-error" @enderror
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs">
                        @error('name')
                            <p id="aspirasi-name-error" class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="aspirasi-npm" class="text-xs font-bold text-slate-700">NPM (wajib jika tidak anonim)</label>
                        <input id="aspirasi-npm" name="npm" value="{{ old('npm') }}" inputmode="numeric" maxlength="12"
                            @error('npm') aria-invalid="true" aria-describedby="aspirasi-npm-error" @enderror
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs">
                        @error('npm')
                            <p id="aspirasi-npm-error" class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="aspirasi-message" class="text-xs font-bold text-slate-700">Pesan aspirasi</label>
                    <textarea id="aspirasi-message" name="message" rows="6" required minlength="5" maxlength="5000"
                        @error('message') aria-invalid="true" aria-describedby="aspirasi-message-error" @enderror
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs">{{ old('message') }}</textarea>
                    @error('message')
                        <p id="aspirasi-message-error" class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full py-3.5 rounded-full bg-[#334EAC] hover:bg-blue-800 text-white font-extrabold text-sm transition-all shadow-md">
                    Kirim Aspirasi
                </button>
            </form>

        </div>

    </main>

    <x-footer />

</body>
</html>
