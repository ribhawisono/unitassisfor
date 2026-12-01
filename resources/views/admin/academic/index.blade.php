@php
    $importActive = $kind === 'schedules' && (request('panel') === 'import' || $errors->import->any() || session()->has('scheduleImportReport'));
    $emptyForm = [];
    foreach ($fields as $field) {
        $emptyForm[$field['name']] = match (true) {
            $field['type'] === 'checkbox' => false,
            $field['type'] === 'select' => array_key_first($field['options']),
            $field['type'] === 'terms' => (string) ($terms->first()->id ?? ''),
            $field['type'] === 'classes' => (string) ($classes->first()->id ?? ''),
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
                @if ($kind === 'schedules')
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('admin.academic.index', 'terms') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-[#334EAC] hover:border-[#334EAC]">Periode Akademik</a>
                        <a href="{{ route('admin.academic.index', 'classes') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-[#334EAC] hover:border-[#334EAC]">Kelas</a>
                    </div>
                @endif
            </div>
            @unless ($importActive)
            <button type="button" @click="openCreate()" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-[#334EAC] px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#293f8b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC] focus-visible:ring-offset-2">
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Tambah
            </button>
            @endunless
        </header>

        @if (session('warning'))
            <p role="status" class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">{{ session('warning') }}</p>
        @endif
        @if (session('success'))
            <p role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</p>
        @endif

        @if ($kind === 'schedules')
            @include('admin.academic.schedule-tools')
        @endif

        @unless ($importActive)
        @if ($kind === 'schedules')
            <form method="GET" action="{{ route('admin.academic.index', $kind) }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Periode
                    <select name="term" class="min-w-44 rounded-lg border border-slate-300 bg-white p-2.5">
                        <option value="">Semua periode</option>
                        @foreach ($terms as $term)
                            <option value="{{ $term->id }}" @selected((string) request('term') === (string) $term->id)>{{ $term->academic_year }} · {{ ucfirst($term->term) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Kelas
                    <select name="class" class="min-w-44 rounded-lg border border-slate-300 bg-white p-2.5">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) request('class') === (string) $class->id)>Semester {{ $class->semester }} · {{ $class->code }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Jenis Jadwal
                    <select name="type" class="min-w-40 rounded-lg border border-slate-300 bg-white p-2.5">
                        <option value="">Semua jenis</option>
                        <option value="kuliah" @selected(request('type') === 'kuliah')>Kuliah</option>
                        <option value="praktikum" @selected(request('type') === 'praktikum')>Praktikum</option>
                    </select>
                </label>
                <button class="rounded-lg bg-[#334EAC] px-4 py-2.5 text-sm font-semibold text-white">Terapkan filter</button>
            </form>
        @endif

        <div class="max-w-full overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm" tabindex="0" role="region" aria-label="Tabel {{ $title }}">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="p-3">Data</th>
                        @if ($kind === 'schedules')
                            <th scope="col" class="p-3">Kelas</th>
                            <th scope="col" class="p-3">Hari & Waktu</th>
                            <th scope="col" class="p-3">Jenis</th>
                        @elseif ($kind === 'timelines')
                            <th scope="col" class="p-3">Periode & Tanggal</th>
                            <th scope="col" class="p-3">Status</th>
                        @elseif ($kind === 'groups')
                            <th scope="col" class="p-3">Angkatan / Kelas</th>
                            <th scope="col" class="p-3">Status</th>
                        @elseif ($kind === 'faqs')
                            <th scope="col" class="p-3">Penempatan</th>
                            <th scope="col" class="p-3">Status</th>
                        @elseif ($kind === 'classes')
                            <th scope="col" class="p-3">Semester / Angkatan</th>
                            <th scope="col" class="p-3">Periode ID</th>
                        @elseif ($kind === 'terms')
                            <th scope="col" class="p-3">Semester</th>
                            <th scope="col" class="p-3">Jadwal Terbit</th>
                        @endif
                        <th scope="col" class="p-3">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="max-w-md break-words p-3">
                                @if ($kind === 'schedules')
                                    <p class="font-bold text-slate-900">{{ $row->course_name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $row->course_code ?: 'Tanpa kode' }} · {{ $row->lecturer ?: 'Dosen belum diisi' }}</p>
                                @elseif ($kind === 'timelines')
                                    <p class="font-bold text-slate-900">{{ $row->title }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $row->type }}{{ $row->source_url ? ' · '.$row->source_url : '' }}</p>
                                @elseif ($kind === 'groups')
                                    <p class="font-bold text-slate-900">{{ $row->title }}</p>
                                    <a href="{{ $row->url }}" class="mt-1 block break-all text-xs text-[#334EAC] underline" target="_blank" rel="noopener noreferrer">{{ $row->url }}</a>
                                @elseif ($kind === 'faqs')
                                    <p class="font-bold text-slate-900">{{ $row->question }}</p>
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $row->answer }}</p>
                                @elseif ($kind === 'classes')
                                    <p class="font-bold text-slate-900">{{ $row->code }}</p>
                                @elseif ($kind === 'terms')
                                    <p class="font-bold text-slate-900">{{ $row->academic_year }}</p>
                                @endif
                            </td>
                            @if ($kind === 'schedules')
                                <td class="p-3">Semester {{ $row->class_semester }} · {{ $row->class_code }}</td>
                                <td class="whitespace-nowrap p-3">{{ $row->weekday }}<br>{{ substr($row->starts_at, 0, 5) }}–{{ substr($row->ends_at, 0, 5) }}</td>
                                <td class="p-3">{{ ucfirst($row->type) }}</td>
                            @elseif ($kind === 'timelines')
                                <td class="p-3">{{ $row->academic_year ?? $row->term_id }}<br>{{ $row->starts_on }}–{{ $row->ends_on }}</td>
                                <td class="p-3">{{ $row->is_published ? 'Terbit' : 'Draf' }}</td>
                            @elseif ($kind === 'groups')
                                <td class="p-3">{{ $row->cohort_year ?: 'Semua angkatan' }}{{ $row->class_id ? ' · Kelas ID '.$row->class_id : '' }}</td>
                                <td class="p-3">{{ $row->is_published ? 'Terbit' : 'Draf' }}</td>
                            @elseif ($kind === 'faqs')
                                <td class="p-3">{{ ucfirst($row->placement) }}</td>
                                <td class="p-3">{{ $row->is_published ? 'Terbit' : 'Draf' }}</td>
                            @elseif ($kind === 'classes')
                                <td class="p-3">Semester {{ $row->semester }} · Angkatan {{ $row->cohort_year ?: '—' }}</td>
                                <td class="p-3">{{ $row->term_id }}</td>
                            @elseif ($kind === 'terms')
                                <td class="p-3">{{ ucfirst($row->term) }}</td>
                                <td class="p-3">{{ $row->published_at ?: 'Belum terbit' }}</td>
                            @endif
                            <td class="whitespace-nowrap p-3">
                                <button type="button" @click="openEdit(@js($row))" class="font-semibold text-[#334EAC] underline underline-offset-2">Edit</button>
                                <form method="POST" action="{{ route('admin.academic.delete', [$kind, $row->id]) }}" class="mt-2" onsubmit="return confirm('Hapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="font-semibold text-red-700 underline underline-offset-2">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-8 text-center text-sm text-slate-500">Belum ada data.</td></tr>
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
                            <label class="grid min-w-0 content-start gap-1.5 text-sm font-semibold text-slate-700 {{ in_array($field['type'], ['textarea', 'dates']) ? 'sm:col-span-2' : '' }}">
                                {{ $field['label'] }}
                                @if ($field['type'] === 'terms' || $field['type'] === 'classes')
                                    <select name="{{ $name }}" x-model="form.{{ $name }}" @required(!empty($field['required'])) class="min-w-0 rounded-lg border border-slate-300 bg-white p-3">
                                        <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                        @if ($field['type'] === 'terms')
                                            @foreach ($terms as $term)
                                                <option value="{{ $term->id }}">{{ $term->academic_year }} · {{ ucfirst($term->term) }}</option>
                                            @endforeach
                                        @else
                                            @foreach ($classes as $class)
                                                <option value="{{ $class->id }}">Semester {{ $class->semester }} · {{ $class->code }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                @elseif ($field['type'] === 'select')
                                    <select name="{{ $name }}" x-model="form.{{ $name }}" @required(!empty($field['required'])) class="min-w-0 rounded-lg border border-slate-300 bg-white p-3">
                                        @foreach ($field['options'] as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @elseif (in_array($field['type'], ['textarea', 'dates']))
                                    <textarea name="{{ $name }}" x-model="form.{{ $name }}" rows="{{ $field['type'] === 'dates' ? 4 : 3 }}" @required(!empty($field['required'])) class="min-w-0 rounded-lg border border-slate-300 p-3"></textarea>
                                    @if ($field['type'] === 'dates')
                                        <span class="text-xs font-normal text-slate-500">Pisahkan tanggal dengan baris baru atau koma (YYYY-MM-DD).</span>
                                    @endif
                                @else
                                    <input name="{{ $name }}" type="{{ $field['type'] }}" x-model="form.{{ $name }}" @required(!empty($field['required'])) class="min-w-0 rounded-lg border border-slate-300 p-3">
                                @endif
                                @error($name)<span class="text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                            </label>
                        @endif
                    @endforeach
                    <div class="sticky bottom-0 -mx-5 -mb-5 flex justify-end gap-3 border-t border-slate-200 bg-white p-4 sm:col-span-2">
                        <button type="button" @click="closeModal()" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#334EAC] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#293f8b]">Simpan</button>
                    </div>
                </form>
            </section>
        </div>
        @endunless
    </div>
</x-admin-layout>
