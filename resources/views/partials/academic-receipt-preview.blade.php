<div x-data="receiptPreview" @preview-receipt.window="open($event.detail)">
    <dialog x-ref="dialog" @close="clear()" aria-labelledby="receipt-heading"
            class="m-auto max-h-[95dvh] w-[calc(100%-1.5rem)] max-w-2xl overflow-auto rounded-3xl border border-slate-200 bg-white p-0 text-slate-900 backdrop:bg-slate-900/60">
        <div class="flex max-h-[94dvh] flex-col gap-3 p-4 sm:gap-4 sm:p-6">
            <header class="flex items-center justify-between">
                <h2 id="receipt-heading" class="text-xl font-bold">Preview Gambar</h2>
                <button type="button" autofocus @click="$refs.dialog.close()" aria-label="Tutup preview" class="size-11 rounded-full text-2xl hover:bg-slate-100">×</button>
            </header>
            <fieldset>
                <legend class="mb-2 text-sm font-semibold">Tema Warna</legend>
                <div class="flex flex-wrap gap-1.5">
                    @foreach (['biru' => '#334EAC', 'putih' => '#F8FAFC', 'hitam' => '#090D16', 'hijau' => '#166534', 'pink' => '#BE185D'] as $key => $color)
                        <button type="button" @click="selectTheme('{{ $key }}')" :aria-pressed="theme === '{{ $key }}'"
                                :class="theme === '{{ $key }}' ? 'border-[#334EAC] bg-primary-50' : 'border-slate-200'"
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-2 text-xs font-bold">
                            <span aria-hidden="true" class="size-3 rounded-full border border-slate-300" style="background: {{ $color }}"></span>{{ ucfirst($key) }}
                        </button>
                    @endforeach
                </div>
            </fieldset>
            <div class="min-h-0 max-h-[62vh] overflow-y-auto rounded-xl border border-slate-200 bg-slate-100 p-3">
                <template x-if="url"><img :src="url" :alt="receipt.title" class="block h-auto w-full"></template>
                <p role="status" x-show="!url" x-text="error || 'Menyiapkan gambar…'" class="text-sm text-slate-600"></p>
            </div>
            <p class="text-sm text-slate-600">Di HP, kamu juga bisa tekan tahan gambar untuk menyimpan langsung ke galeri.</p>
            <footer class="flex flex-wrap justify-end gap-2">
                <button type="button" class="public-copy-button" @click="$refs.dialog.close()">Tutup</button>
                <button type="button" class="rounded-full bg-[#334EAC] px-4 py-2 text-sm font-bold text-white disabled:opacity-50" :disabled="!url" @click="save()">Simpan Gambar (PNG)</button>
            </footer>
        </div>
    </dialog>
</div>
