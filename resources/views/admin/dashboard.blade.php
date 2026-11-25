<x-admin-layout>
    <x-slot:head><title>Panel Admin - Unitas SI</title></x-slot:head>

    <h1 class="text-3xl font-black text-slate-900">Dashboard</h1>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Artikel Pending', $pendingCount, route('admin.submissions', ['status' => 'pending'])],
            ['Artikel Disetujui', $approvedCount, route('admin.submissions', ['status' => 'approved'])],
            ['Total Pengurus', $membersCount, route('admin.members')],
            ['Total Aspirasi', $aspirasiCount, route('admin.aspirasi')],
        ] as [$label, $count, $url])
            <a href="{{ $url }}" class="block space-y-2 rounded-xl border border-slate-200 bg-white p-5 transition-colors hover:border-[#334EAC] focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                <span class="text-sm font-semibold text-slate-600">{{ $label }}</span>
                <p @if ($label === 'Total Aspirasi') id="aspirasi-count" @endif class="text-4xl font-black text-[#334EAC]">{{ $count }}</p>
            </a>
        @endforeach
    </div>
</x-admin-layout>
