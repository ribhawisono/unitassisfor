<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aspirasi Mahasiswa - Admin Unitas SI</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-100 text-slate-800">
    <main class="mx-auto max-w-4xl space-y-6 p-6">
        <a href="{{ route('admin.dashboard') }}" class="text-sm font-bold text-blue-700">Kembali ke dashboard</a>
        <h1 class="text-3xl font-bold">Aspirasi Mahasiswa</h1>

        @forelse ($aspirasis as $aspirasi)
            <article class="space-y-2 rounded-xl border border-slate-200 bg-white p-4">
                <h2 class="font-bold">{{ $aspirasi->anonymous ? 'Anonim' : $aspirasi->name }}</h2>
                @unless ($aspirasi->anonymous)
                    <p class="text-sm">NPM {{ $aspirasi->npm }}</p>
                @endunless
                <time datetime="{{ $aspirasi->created_at->toAtomString() }}" class="text-sm text-slate-600">
                    {{ $aspirasi->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                </time>
                <p class="whitespace-pre-wrap break-words">{{ $aspirasi->message }}</p>
            </article>
        @empty
            <p>Belum ada aspirasi yang diterima.</p>
        @endforelse

        {{ $aspirasis->links() }}
    </main>
</body>
</html>
