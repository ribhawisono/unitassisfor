<x-site-layout body-class="bg-slate-50 text-slate-800 antialiased">
    <x-slot:head>{{ $head ?? '' }}</x-slot:head>

    <div data-admin-shell class="min-h-screen lg:flex">
        @if ($savedDraft = session('saved_content_draft'))
            <span hidden data-saved-draft-path="{{ $savedDraft['path'] }}" data-saved-draft-revision="{{ $savedDraft['revision'] }}"></span>
        @endif
        <x-admin-sidebar />
        <main class="admin-content min-w-0 flex-1 space-y-8 p-4 sm:p-6 lg:p-10">
            @if (session('success'))
                <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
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
