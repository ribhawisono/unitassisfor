@php
    $workspaceUrl = route('admin.academic.workspace.show', $class->id);
    $button = 'inline-flex min-h-11 items-center justify-center rounded-full bg-[#334EAC] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#293f8b] disabled:opacity-50';
    $secondary = 'inline-flex min-h-11 items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-[#334EAC] hover:border-[#334EAC] disabled:opacity-50';
    $defaults = array_fill_keys(array_column($fields, 'name'), '');
    $defaults['type'] = 'kuliah';
    $defaults['weekday'] = 'Senin';
    $oldRows = old('rows');
    $oldRows = is_array($oldRows) && $oldRows !== [] ? array_slice($oldRows, 0, $maxBatch, true) : [[]];
    $batchRows = [];
    foreach ($oldRows as $key => $row) {
        $values = $defaults;
        $rowErrors = [];
        foreach ($defaults as $field => $value) {
            if (is_array($row) && array_key_exists($field, $row)) {
                $values[$field] = is_scalar($row[$field]) ? (string) $row[$field] : '';
            }
            if ($errors->workspaceBatch->has("rows.$key.$field")) {
                $rowErrors[$field] = $errors->workspaceBatch->first("rows.$key.$field");
            }
        }
        $batchRows[] = ['id' => count($batchRows), 'values' => $values, 'errors' => (object) $rowErrors, 'message' => $errors->workspaceBatch->getMessages()["rows.$key"][0] ?? ''];
    }
@endphp
<x-admin-layout>
    <header class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-600">Ruang Kerja Jadwal</p>
            <h1 class="mt-1 break-words text-2xl font-black text-slate-900">Kelas {{ $class->code }}</h1>
            <p class="mt-2 text-sm text-slate-700">Semester {{ $class->semester }} · {{ $term->academic_year }} · {{ ucfirst($term->term) }}@if ($class->cohort_year) · Angkatan {{ $class->cohort_year }}@endif</p>
        </div>
        <a href="{{ route('admin.academic.index', 'schedules') }}" class="{{ $button }} self-start text-center">← Kembali ke Menu Utama Jadwal Akademik</a>
    </header>

    @if (session('reminder'))
        <p role="status" class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">{{ session('reminder') }}</p>
    @endif
    @if ($term->schedule_archived_at)
        <p role="status" class="mb-4 rounded-lg border border-slate-200 bg-slate-100 p-3 text-sm text-slate-700">Periode arsip · Jadwal hanya dapat dilihat.</p>
    @endif
    @error('term_id')<p role="alert" class="mb-4 text-sm text-red-700">{{ $message }}</p>@enderror

    @if (session('warning'))
        <p role="status" class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">{{ session('warning') }}</p>
    @endif

    @if ($edit)
        <section id="edit-jadwal" aria-labelledby="edit-title" class="mb-6 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 id="edit-title" class="break-words text-lg font-black text-slate-900">Edit {{ $edit->course_name }}</h2>
            <form method="POST" action="{{ route('admin.academic.workspace.update', [$class->id, $edit->id]) }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @csrf
                @method('PUT')
                @foreach ($fields as $field)
                    @include('admin.academic.workspace-field', ['batch' => false])
                @endforeach
                <p class="text-xs text-slate-500 sm:col-span-2 lg:col-span-4">Gunakan format YYYY-MM-DD. Pisahkan tanggal dengan koma atau baris baru.</p>
                <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
                    <button type="submit" class="{{ $button }}">Simpan Perubahan</button>
                    <a href="{{ $workspaceUrl }}" class="{{ $secondary }}">Batal</a>
                </div>
            </form>
        </section>
    @endif

    <section aria-labelledby="saved-title" class="mb-6">
        <h2 id="saved-title" class="mb-3 text-lg font-black text-slate-900">Jadwal Tersimpan <span class="ml-1 text-sm font-semibold text-slate-600">({{ $rows->count() }})</span></h2>
        <div class="max-w-full overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm" tabindex="0" role="region" aria-labelledby="saved-title">
            <table class="w-full min-w-[620px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="p-3">Mata Kuliah</th>
                        <th scope="col" class="p-3">Hari &amp; Waktu</th>
                        <th scope="col" class="p-3">Dosen &amp; Ruang</th>
                        <th scope="col" class="p-3">SKS</th>
                        @unless ($term->schedule_archived_at)<th scope="col" class="p-3">Tindakan</th>@endunless
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="align-top">
                            <td class="max-w-xs break-words p-3"><strong>{{ $row->course_name }}</strong><br><span class="text-slate-600">{{ ucfirst($row->type) }}@if ($row->course_code) · {{ $row->course_code }}@endif</span></td>
                            <td class="whitespace-nowrap p-3"><strong>{{ $row->weekday }}</strong><br>{{ substr($row->starts_at, 0, 5) }}–{{ substr($row->ends_at, 0, 5) }}</td>
                            <td class="max-w-xs break-words p-3">{{ $row->lecturer ?: '—' }}<br><span class="text-slate-600">{{ $row->room ?: '—' }}</span></td>
                            <td class="p-3">{{ $row->sks ?? '—' }}</td>
                            @unless ($term->schedule_archived_at)
                            <td class="p-3">
                                <div class="flex min-h-8 items-center gap-3">
                                    <a href="{{ route('admin.academic.workspace.show', ['classId' => $class->id, 'edit' => $row->id]) }}#edit-jadwal" aria-label="Edit {{ $row->course_name }}" class="font-bold text-[#334EAC] underline underline-offset-2">Edit</a>
                                    <form method="POST" action="{{ route('admin.academic.workspace.delete', [$class->id, $row->id]) }}" x-data="{}" @submit="if (!confirm($el.dataset.message)) $event.preventDefault()" data-message="Hapus jadwal {{ $row->course_name }} dari kelas {{ $class->code }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button aria-label="Hapus {{ $row->course_name }}" class="font-bold text-red-700 underline underline-offset-2">Hapus</button>
                                    </form>
                                </div>
                            </td>
                            @endunless
                        </tr>
                    @empty
                        <tr><td colspan="{{ $term->schedule_archived_at ? 4 : 5 }}" class="p-8 text-center text-slate-600">Belum ada jadwal untuk kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @unless ($term->schedule_archived_at)
    <section aria-labelledby="batch-title" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h2 id="batch-title" class="text-lg font-black text-slate-900">Tambah Jadwal Kelas {{ $class->code }}</h2>
        @if ($errors->workspaceBatch->has('rows') || $errors->workspaceBatch->has('rows.*'))
            <p role="alert" class="mt-2 text-sm font-semibold text-red-700">{{ $errors->workspaceBatch->first('rows') ?: 'Periksa baris yang ditandai sebelum menyimpan kembali.' }}</p>
        @endif
        <form method="POST" action="{{ route('admin.academic.workspace.store', $class->id) }}" class="mt-4 space-y-4"
              x-data="{ rows: @js($batchRows), defaults: @js($defaults), nextId: {{ count($batchRows) }} }">
            @csrf
            <template x-for="(row, index) in rows" :key="row.id">
                <fieldset class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <legend class="px-1 text-sm font-bold text-slate-900" x-text="'Baris ' + (index + 1)"></legend>
                    <p x-show="row.message" x-text="row.message" class="mb-2 text-sm font-semibold text-red-700"></p>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($fields as $field)
                            @continue(! ($field['required'] ?? false) && ! in_array($field['name'], ['lecturer', 'room', 'sks'], true))
                            @include('admin.academic.workspace-field', ['batch' => true])
                        @endforeach
                    </div>
                    <details class="mt-3" :open="!!(row.errors.course_code || row.errors.note || row.errors.sort_order || row.errors.dates_before || row.errors.dates_after)">
                        <summary class="w-fit cursor-pointer text-sm font-bold text-[#334EAC]">Detail tambahan</summary>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ($fields as $field)
                                @continue(($field['required'] ?? false) || in_array($field['name'], ['lecturer', 'room', 'sks'], true))
                                @include('admin.academic.workspace-field', ['batch' => true])
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-slate-500">Gunakan format YYYY-MM-DD. Pisahkan tanggal dengan koma atau baris baru.</p>
                    </details>
                    <button type="button" @click="rows.splice(index, 1)" :disabled="rows.length === 1" :aria-label="'Hapus baris ' + (index + 1)" class="mt-3 min-h-9 text-sm font-bold text-red-700 underline underline-offset-2 disabled:opacity-50">Hapus Baris</button>
                </fieldset>
            </template>
            <div x-cloak class="flex flex-wrap gap-2">
                <button type="button" @click="rows.push({id: nextId++, values: {...defaults}, errors: {}, message: ''}); $nextTick(() => $el.closest('form').querySelectorAll('fieldset:last-of-type input')[0]?.focus())" :disabled="rows.length >= {{ $maxBatch }}" class="{{ $secondary }}">+ Tambah Baris</button>
                <button type="submit" class="{{ $button }}">Simpan Semua Jadwal Kelas</button>
            </div>
        </form>
    </section>
    @endunless
</x-admin-layout>
