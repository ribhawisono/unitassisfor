<x-site-layout body-class="admin-theme bg-[#0A0F1D] text-[#CBD5E1] antialiased">
    <x-slot:head>{{ $head ?? '' }}</x-slot:head>

    <div data-admin-shell class="min-h-screen lg:flex">
        @if ($savedDraft = session('saved_content_draft'))
            <span hidden data-saved-draft-path="{{ $savedDraft['path'] }}" data-saved-draft-revision="{{ $savedDraft['revision'] }}"></span>
        @endif
        <x-admin-sidebar />
        <main class="admin-content min-w-0 flex-1 space-y-8 p-4 sm:p-6 lg:p-10">
            @if (session('success'))
                <p role="status" class="rounded-xl border border-emerald-500/25 bg-emerald-500/10 p-4 text-sm text-emerald-300">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-rose-500/25 bg-rose-500/10 p-4 text-sm text-rose-300">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-2">Jika memilih file sebelumnya, pilih kembali sebelum menyimpan.</p>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</x-site-layout>
