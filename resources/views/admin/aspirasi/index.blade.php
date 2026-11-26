<x-admin-layout>
    <x-slot:head><title>Aspirasi Mahasiswa - Admin Unitas SI</title></x-slot:head>

    <div>
        <h1 class="text-3xl font-black text-slate-900">Aspirasi Mahasiswa</h1>
        <p class="mt-2 text-sm text-slate-600">Baca kiriman mahasiswa dan tandai pesan yang telah ditinjau.</p>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white" tabindex="0" aria-label="Tabel aspirasi">
        <table class="w-full min-w-[44rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Pengirim / NPM</th>
                    <th scope="col" class="px-4 py-3">Ringkasan Aspirasi</th>
                    <th scope="col" class="px-4 py-3">Waktu Kirim</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($aspirasis as $aspirasi)
                    @php($reviewed = $aspirasi->status === \App\Models\Aspirasi::REVIEWED)
                    <tr class="align-top" x-data="{ confirmDelete: false }">
                        <td class="px-4 py-4">
                            @if ($aspirasi->anonymous)
                                <span class="rounded-full bg-slate-100 px-2 py-1 font-medium">Anonim</span>
                            @else
                                <p class="font-bold">{{ $aspirasi->name }}</p>
                                <p class="text-slate-600">{{ $aspirasi->npm }}</p>
                            @endif
                        </td>
                        <td class="max-w-xs px-4 py-4">
                            <p class="line-clamp-2 break-words">{{ \Illuminate\Support\Str::limit($aspirasi->message, 180) }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                            <time datetime="{{ $aspirasi->created_at->toAtomString() }}">{{ $aspirasi->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time>
                        </td>
                        <td class="px-4 py-4">
                            <span @class(['rounded-full px-2.5 py-1 text-xs font-bold', 'bg-[#334EAC]/10 text-[#334EAC]' => $reviewed, 'bg-slate-100 text-slate-700' => !$reviewed])>
                                {{ $reviewed ? 'DITINJAU' : 'PENDING' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <button type="button" @click="$refs.review.showModal()" aria-haspopup="dialog"
                                    class="rounded-lg bg-[#334EAC] px-3 py-2 font-semibold text-white hover:bg-[#334EAC]/90 focus-visible:ring-2 focus-visible:ring-[#334EAC] focus-visible:ring-offset-2">
                                Review Isi <span aria-hidden="true">→</span>
                            </button>

                            <dialog x-ref="review" @close="confirmDelete = false" aria-labelledby="review-title-{{ $aspirasi->id }}"
                                    class="m-auto max-h-[85dvh] w-[calc(100%-2rem)] max-w-xl overflow-y-auto whitespace-normal rounded-xl border border-slate-200 bg-white p-6 text-slate-800 shadow-xl backdrop:bg-slate-950/65">
                                <div class="flex items-start justify-between gap-4">
                                    <h2 id="review-title-{{ $aspirasi->id }}" class="text-xl font-bold">Isi aspirasi</h2>
                                    <form method="dialog"><button x-ref="closeReview" autofocus class="rounded-lg border border-slate-200 px-3 py-2">Tutup</button></form>
                                </div>
                                <p class="mt-4 font-bold">{{ $aspirasi->anonymous ? 'Anonim' : $aspirasi->name }}</p>
                                @unless ($aspirasi->anonymous)
                                    <p class="text-sm text-slate-600">NPM {{ $aspirasi->npm }}</p>
                                @endunless
                                <time class="text-sm text-slate-600" datetime="{{ $aspirasi->created_at->toAtomString() }}">{{ $aspirasi->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time>
                                <p class="mt-4 whitespace-pre-wrap [overflow-wrap:anywhere] rounded-lg bg-slate-50 p-4">{{ $aspirasi->message }}</p>

                                <div class="mt-6 flex flex-wrap gap-3">
                                    @unless ($reviewed)
                                        <form method="POST" action="{{ route('admin.aspirasi.review', $aspirasi, absolute: false) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="rounded-lg bg-[#334EAC] px-4 py-2 font-semibold text-white">Tandai Sudah Ditinjau</button>
                                        </form>
                                    @endunless
                                    <button type="button" :disabled="confirmDelete" @click="confirmDelete = true"
                                            class="rounded-lg border border-rose-200 px-4 py-2 font-semibold text-rose-700 disabled:opacity-40">Hapus Aspirasi</button>
                                </div>

                                <template x-if="confirmDelete">
                                    <div x-init="$nextTick(() => $refs.cancelDelete.focus())" class="mt-4 space-y-3 rounded-lg border border-rose-200 p-4">
                                        <p role="alert">Hapus aspirasi ini secara permanen?</p>
                                        <div class="flex flex-wrap gap-3">
                                            <button type="button" x-ref="cancelDelete" @click="$refs.closeReview.focus(); confirmDelete = false"
                                                    class="rounded-lg border border-slate-200 px-3 py-2">Batalkan</button>
                                            <form method="POST" action="{{ route('admin.aspirasi.destroy', $aspirasi, absolute: false) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="rounded-lg bg-rose-700 px-4 py-2 font-semibold text-white">Ya, hapus permanen</button>
                                            </form>
                                        </div>
                                    </div>
                                </template>
                            </dialog>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-600">Belum ada aspirasi yang diterima.
                        <p class="mt-2">Kiriman dari formulir Aspirasi akan muncul di sini.</p>
                        <a href="{{ route('aspirasi.create') }}" class="mt-2 inline-block text-[#334EAC] underline">Buka formulir Aspirasi</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $aspirasis->links() }}
</x-admin-layout>
