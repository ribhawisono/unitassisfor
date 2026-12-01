@php
    $scheduleUrl = route('admin.academic.index', 'schedules');
    $termLabels = $terms->mapWithKeys(fn ($term) => [$term->id => $term->academic_year.' · '.ucfirst($term->term)]);
    $selectedTerm = old('term_id', request('term', $terms->first()->id ?? ''));
    $control = 'min-w-0 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#334EAC] focus:ring-[#334EAC]';
    $button = 'inline-flex min-h-11 items-center justify-center rounded-full bg-[#334EAC] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#293f8b] disabled:opacity-50';
@endphp

<nav aria-label="Menu jadwal akademik" class="mb-4 flex flex-wrap gap-2">
    <a href="{{ $scheduleUrl }}" @if (! $importActive) aria-current="page" @endif class="rounded-full px-4 py-2 text-sm font-bold {{ $importActive ? 'bg-white text-[#334EAC] ring-1 ring-slate-200' : 'bg-slate-900 text-white' }}">Jadwal &amp; Ruang Kerja Kelas</a>
    <a href="{{ route('admin.academic.index', ['kind' => 'schedules', 'panel' => 'import', 'import_term' => request()->integer('term') ?: null]) }}" @if ($importActive) aria-current="page" @endif class="rounded-full px-4 py-2 text-sm font-bold {{ $importActive ? 'bg-slate-900 text-white' : 'bg-white text-[#334EAC] ring-1 ring-slate-200' }}">Import JSON</a>
</nav>

@if ($importActive)
    @include('admin.academic.schedule-import')
@else
    <section class="mb-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="class-selector-heading">
        <h2 id="class-selector-heading" class="text-lg font-black text-slate-900">Cari &amp; Pilih Kelas</h2>
        <form x-data="{ query: '', selected: '' }" @submit.prevent="if (selected) window.location.assign(selected)" class="mt-3 grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto]">
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Cari kode kelas
                <input type="search" x-model.trim="query" @input="selected = ''" placeholder="Contoh: R5G" class="{{ $control }}" maxlength="30">
            </label>
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Kelas yang tersedia
                <select x-model="selected" class="{{ $control }}">
                    <option value="">Pilih kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ route('admin.academic.workspace.show', $class->id) }}" x-bind:hidden="!$el.dataset.code.includes(query.toLowerCase())" x-bind:disabled="!$el.dataset.code.includes(query.toLowerCase())" data-code="{{ mb_strtolower($class->code) }}">{{ $class->code }} · Semester {{ $class->semester }} · {{ $termLabels[$class->term_id] ?? '' }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="{{ $button }}" :disabled="!selected">Buka Ruang Kerja</button>
        </form>

        <details class="mt-4 border-t border-slate-200 pt-3" @if ($errors->workspace->any()) open @endif>
            <summary class="w-fit cursor-pointer text-sm font-bold text-[#334EAC]">Buka atau buat kelas dari kode</summary>
            <form method="POST" action="{{ route('admin.academic.workspace.open') }}" class="mt-3 grid items-start gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_7rem_auto]">
                @csrf
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Kode Kelas
                    <input name="code" value="{{ is_scalar(old('code')) ? old('code') : '' }}" class="{{ $control }}" placeholder="Contoh: R5G" maxlength="30" required>
                    @error('code', 'workspace')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Periode Akademik
                    <select name="term_id" class="{{ $control }}" required>
                        <option value="">Pilih periode</option>
                        @foreach ($termLabels as $id => $label)
                            <option value="{{ $id }}" @selected(is_scalar($selectedTerm) && (string) $selectedTerm === (string) $id)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('term_id', 'workspace')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Semester
                    <input type="number" name="semester" value="{{ is_scalar(old('semester')) ? old('semester') : '' }}" min="1" max="14" class="{{ $control }}" required>
                    @error('semester', 'workspace')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="{{ $button }} mt-1 sm:self-start lg:mt-6" @disabled($terms->isEmpty())>Buka atau Buat Kelas</button>
            </form>
            @if ($terms->isEmpty())
                <p class="mt-3 text-sm text-slate-600">Tambahkan periode akademik sebelum membuat kelas. <a href="{{ route('admin.academic.index', ['kind' => 'terms', 'create' => 1]) }}" class="font-semibold text-[#334EAC] underline">Tambah periode</a></p>
            @endif
        </details>
    </section>
@endif
