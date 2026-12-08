@php
    $emptyForm = [];
    foreach ($fields as $field) {
        $emptyForm[$field['name']] = match (true) {
            $field['type'] === 'checkbox' => false,
            $field['type'] === 'select' => array_key_first($field['options']),
            $field['type'] === 'terms' => (string) ($terms->first()->id ?? ''),
            $field['name'] === 'semester' => 1,
            default => '',
        };
    }
@endphp

<x-admin-layout>
    <div x-data="{
        open: @js($edit !== null || $createMode),
        editing: @js($edit !== null),
        form: @js($initialForm),
        defaults: @js((object) $emptyForm),
        storeUrl: @js($storeUrl),
        updateUrl: @js($updateUrl),
        get formAction() {
            return this.editing ? this.updateUrl.replace('__ID__', this.form.id) : this.storeUrl;
        },
        openCreate() {
            this.editing = false;
            this.form = { ...this.defaults };
            this.open = true;
            this.updateQuery('create', '1');
            this.$nextTick(() => this.$refs.modalTitle.focus());
        },
        openEdit(row) {
            this.editing = true;
            this.form = { ...row };
            this.open = true;
            this.updateQuery('edit', row.id);
            this.$nextTick(() => this.$refs.modalTitle.focus());
        },
        closeModal() {
            this.open = false;
            this.updateQuery(null, null);
        },
        updateQuery(key, value) {
            const url = new URL(window.location.href);
            url.searchParams.delete('edit');
            url.searchParams.delete('create');
            if (key) url.searchParams.set(key, value);
            window.history.replaceState(window.history.state, '', url);
        }
    }" @keydown.escape.window="if (open) closeModal()">
        <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-black text-slate-900">{{ $title }}</h1>
                <p class="mt-2 text-sm text-slate-500">{{ $kind === 'timelines' ? 'Kelola agenda dan surat edaran per tahun akademik.' : 'Kelola pertanyaan dan jawaban yang tampil di website.' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
            @if ($kind === 'timelines')
                <button type="button" class="admin-secondary" @click="$refs.importDialog.showModal()">Import JSON</button>
            @endif
            <button type="button" @click="openCreate()" class="admin-primary shrink-0">
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Tambah
            </button>
            </div>
        </header>
        @if ($kind === 'timelines')
            @include('admin.academic.calendar-import')
        @endif

        @if (session('warning'))
            <p role="status" class="mb-4 rounded-lg border border-amber-500/25 bg-amber-500/10 p-3 text-sm text-amber-300">{{ session('warning') }}</p>
        @endif
        @if (session('success'))
            <p role="status" class="mb-4 rounded-lg border border-emerald-500/25 bg-emerald-500/10 p-3 text-sm font-semibold text-emerald-300">{{ session('success') }}</p>
        @endif

        <div class="max-w-full overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm" tabindex="0" role="region" aria-label="Tabel {{ $title }}">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="p-3">Data</th>
                        @if ($kind === 'timelines')
                            <th scope="col" class="p-3">Periode & Tanggal</th>
                            <th scope="col" class="p-3">Status</th>
                        @else
                            <th scope="col" class="p-3">Penempatan</th>
                            <th scope="col" class="p-3">Status</th>
                        @endif
                        <th scope="col" class="p-3">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="max-w-md break-words p-3">
                                @if ($kind === 'timelines')
                                    <p class="font-bold text-slate-900">{{ $row->title }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $row->type }}{{ $row->source_url ? ' · '.$row->source_url : '' }}</p>
                                @else
                                    <p class="font-bold text-slate-900">{{ $row->question }}</p>
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $row->answer }}</p>
                                @endif
                            </td>
                            @if ($kind === 'timelines')
                                <td class="p-3">{{ $terms->firstWhere('id', $row->term_id)?->academic_year ?? '—' }}<br>@if ($row->month_only)
                                    {{ substr($row->starts_on, 0, 7) }}@if (substr($row->ends_on, 0, 7) !== substr($row->starts_on, 0, 7))–{{ substr($row->ends_on, 0, 7) }}@endif
                                @else
                                    {{ $row->starts_on }}–{{ $row->ends_on }}
                                @endif</td>
                                <td class="p-3">{{ $row->is_published ? 'Terbit' : 'Draf' }}</td>
                            @else
                                <td class="p-3">{{ ucfirst($row->placement) }}</td>
                                <td class="p-3">{{ $row->is_published ? 'Terbit' : 'Draf' }}</td>
                            @endif
                            <td class="whitespace-nowrap p-3">
                                <button type="button" @click="openEdit(@js($row))" class="font-semibold text-[#334EAC] underline underline-offset-2">Edit</button>
                                <form method="POST" action="{{ route('admin.academic.delete', [$kind, $row->id]) }}" class="mt-2" onsubmit="return confirm('Hapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="font-semibold text-rose-300 underline underline-offset-2">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-8 text-center text-sm text-slate-500">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $rows->links() }}</div>

        <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4" @click.self="closeModal()">
            <section x-ref="modal" role="dialog" aria-modal="true" aria-labelledby="academic-modal-title" tabindex="-1" class="my-auto max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <header class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white px-5 py-4">
                    <h2 id="academic-modal-title" x-ref="modalTitle" tabindex="-1" class="text-lg font-black text-slate-900" x-text="editing ? 'Edit {{ addslashes($title) }}' : 'Tambah {{ addslashes($title) }}'"></h2>
                    <button type="button" @click="closeModal()" aria-label="Tutup formulir" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]">
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </header>

                <form method="POST" :action="formAction" class="grid gap-4 p-5 sm:grid-cols-2">
                    @csrf
                    <input x-show="editing" :disabled="!editing" type="hidden" name="_method" value="PUT">
                    @foreach ($fields as $field)
                        @php($name = $field['name'])
                        @if ($field['type'] === 'checkbox')
                            <div class="sm:col-span-2">
                                <label class="inline-flex min-h-10 items-center gap-3 text-sm font-semibold text-slate-800">
                                    <input type="hidden" name="{{ $name }}" value="0">
                                    <input type="checkbox" name="{{ $name }}" value="1" x-model="form.{{ $name }}" class="h-4 w-4 rounded border-slate-300 text-[#334EAC] focus:ring-[#334EAC]">
                                    {{ $field['label'] }}
                                </label>
                            </div>
                        @else
                            <label class="grid min-w-0 content-start gap-1.5 text-sm font-semibold text-slate-700 {{ $field['type'] === 'textarea' ? 'sm:col-span-2' : '' }}">
                                {{ $field['label'] }}
                                @if ($field['type'] === 'terms')
                                    <select name="{{ $name }}" x-model="form.{{ $name }}" @required(!empty($field['required'])) class="min-w-0 rounded-lg border border-slate-300 bg-white p-3">
                                        <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                        @foreach ($terms as $term)
                                            <option value="{{ $term->id }}">{{ $term->academic_year }} · {{ ucfirst($term->term) }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($field['type'] === 'select')
                                    <select name="{{ $name }}" x-model="form.{{ $name }}" @required(!empty($field['required'])) class="min-w-0 rounded-lg border border-slate-300 bg-white p-3">
                                        @foreach ($field['options'] as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($field['type'] === 'textarea')
                                    <textarea name="{{ $name }}" x-model="form.{{ $name }}" rows="3" @required(!empty($field['required'])) class="min-w-0 rounded-lg border border-slate-300 p-3"></textarea>

                                @else
                                    <input name="{{ $name }}" type="{{ $field['type'] }}" x-model="form.{{ $name }}" @required(!empty($field['required'])) class="min-w-0 rounded-lg border border-slate-300 p-3">
                                @endif
                                @error($name)<span class="text-xs font-medium text-rose-300">{{ $message }}</span>@enderror
                            </label>
                        @endif
                    @endforeach
                    <div class="sticky bottom-0 -mx-5 -mb-5 flex justify-end gap-3 border-t border-slate-200 bg-white p-4 sm:col-span-2">
                        <button type="button" @click="closeModal()" class="admin-secondary">Batal</button>
                        <button type="submit" class="admin-primary">Simpan</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-admin-layout>
