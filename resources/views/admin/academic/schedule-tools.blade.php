@php
    $scheduleUrl = request()->routeIs('admin.academic.schedules')
        ? route('admin.academic.schedules')
        : route('admin.academic.index', 'schedules');
    $archiveActive = request('panel') === 'archive';
    $importActive = ! $archiveActive && (request('panel') === 'import' || $errors->import->any() || session()->has('scheduleImportReport'));
    $confirmationPhrase = \App\Http\Controllers\AcademicScheduleWorkspaceController::ROLLOVER_CONFIRMATION;
    $nextParity = $parity === 'ganjil' ? 'Genap' : 'Ganjil';
    $switchLabel = 'Ganti ke Periode '.$nextParity;
    $oldSemester = old('semester');
    $selectedSemester = is_scalar($oldSemester) && isset($classMap[$oldSemester]) ? $oldSemester : array_key_first($classMap);
    $control = 'min-w-0 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-[#334EAC] focus:ring-[#334EAC]';
    $button = 'inline-flex min-h-11 items-center justify-center rounded-full bg-[#334EAC] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#293f8b] disabled:opacity-50';
@endphp

<x-admin-layout>
    <h1 class="mb-6 text-2xl font-black text-slate-900">Jadwal Akademik</h1>

    <section x-data="{ confirmed: false, phrase: '', expectedPhrase: @js($confirmationPhrase), get canSubmit() { return this.confirmed && this.phrase === this.expectedPhrase; } }" aria-labelledby="active-semester-title" class="mb-5 rounded-xl bg-slate-900 p-5 text-white">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 id="active-semester-title" class="text-lg font-black">Semester Aktif · {{ ucfirst($parity) }}</h2>
                @if ($term)
                    <p class="mt-1 text-sm text-slate-300">Tahun Akademik {{ $term->academic_year }}</p>
                @endif
            </div>
            <button type="button" @click="$refs.rollover.showModal()" class="{{ $button }}">{{ $switchLabel }}</button>
        </div>
        <div class="mt-4 max-w-3xl space-y-2 text-sm leading-relaxed text-slate-200">
            <p><strong>Ganjil ke Genap.</strong> Semester 1 → 2, 3 → 4, 5 → 6, dan 7 → 8.</p>
            <p><strong>Genap ke Ganjil.</strong> Semester 8 lulus. Semester 2 → 3, 4 → 5, dan 6 → 7. Semester 1 baru dibuka.</p>
            <p>Jadwal lama otomatis tersimpan dan tidak dihapus. Lihat atau pulihkan kapan saja dari tab
                <a href="{{ $scheduleUrl }}?panel=archive" class="font-bold text-white underline underline-offset-2">Arsip Periode</a>.
            </p>
        </div>
        @foreach ($errors->rollover->all() as $message)
            <p role="alert" class="mt-3 text-sm font-semibold text-amber-200">{{ $message }}</p>
        @endforeach
        <dialog x-ref="rollover" @close="confirmed = false; phrase = ''" aria-labelledby="rollover-title" aria-describedby="rollover-impact" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl bg-white p-5 text-slate-900 shadow-xl backdrop:bg-slate-950/60 sm:p-6">
            <h3 id="rollover-title" class="text-lg font-black">{{ $switchLabel }}?</h3>
            <div id="rollover-impact" class="mt-3 space-y-2 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm leading-relaxed text-amber-950">
                <p class="font-bold">Dampak pergantian periode</p>
                <p>
                    @if ($parity === 'ganjil')
                        Semester 1 → 2, 3 → 4, 5 → 6, dan 7 → 8.
                    @else
                        Semester 8 lulus. Semester 2 → 3, 4 → 5, dan 6 → 7. Semester 1 baru dibuka.
                    @endif
                </p>
                @if ($nextYear)
                    <p>Tahun akademik berubah dari {{ $term->academic_year }} menjadi {{ $nextYear }}.</p>
                @elseif ($parity === 'genap')
                    <p>Tahun akademik maju satu tahun. Gunakan format tahun akademik seperti 2026/2027.</p>
                @else
                    <p>Tahun akademik tetap{{ $term ? ' '.$term->academic_year : '' }}.</p>
                @endif
                <p>Semua jadwal periode lama tersimpan di <strong>Arsip Periode</strong> dan dapat dipulihkan. Periode {{ $nextParity }} dimulai dengan jadwal kosong.</p>
            </div>
            <form method="POST" action="{{ route('admin.academic.workspace.rollover') }}" @submit="if (!canSubmit) $event.preventDefault()" class="mt-5 grid gap-4">
                @csrf
                <input type="hidden" name="term_id" value="{{ $term->id ?? '' }}">
                <label class="flex items-start gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="rollover_confirmed" value="1" x-model="confirmed" required class="mt-0.5 size-4 shrink-0 rounded border-slate-300 text-[#334EAC]">
                    Saya memahami perubahan semester aktif ini dan arsip periode lama tetap tersimpan
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Ketik {{ $confirmationPhrase }} untuk mengonfirmasi
                    <input type="text" name="rollover_confirmation_phrase" x-model="phrase" pattern="{{ $confirmationPhrase }}" autocomplete="off" spellcheck="false" required class="{{ $control }}">
                </label>
                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" autofocus @click="$refs.rollover.close()" class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-bold text-slate-700">Batal</button>
                    <button type="submit" class="{{ $button }}" disabled :disabled="!canSubmit">{{ $switchLabel }}</button>
                </div>
            </form>
        </dialog>
    </section>

    <nav aria-label="Menu jadwal akademik" class="mb-4 flex flex-wrap gap-2">
        @foreach ([
            [$scheduleUrl, 'Ruang Kerja Kelas', ! $importActive && ! $archiveActive],
            [$scheduleUrl.'?panel=import', 'Import JSON', $importActive],
            [$scheduleUrl.'?panel=archive', 'Arsip Periode', $archiveActive],
        ] as [$url, $label, $active])
            <a href="{{ $url }}" @if ($active) aria-current="page" @endif class="rounded-full px-4 py-2 text-sm font-bold {{ $active ? 'bg-slate-900 text-white' : 'bg-white text-[#334EAC] ring-1 ring-slate-200' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @if ($archiveActive)
        @include('admin.academic.schedule-archive')
    @elseif ($importActive)
        @include('admin.academic.schedule-import')
    @else
        <form method="POST" action="{{ route('admin.academic.workspace.open') }}"
              x-data="{ classMap: @js($classMap), semester: @js((string) $selectedSemester), code: @js(is_string(old('code')) ? old('code') : '') }"
              @change="if ($event.target.name === 'semester') code = ''"
              class="grid items-start gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:p-5">
            @csrf
            <input type="hidden" name="term_id" value="{{ $term->id ?? '' }}">
            <label class="grid min-w-0 gap-1 text-sm font-semibold text-slate-700">
                Semester
                <select name="semester" x-model="semester" class="{{ $control }}" required>
                    @foreach (array_keys($classMap) as $semester)
                        <option value="{{ $semester }}">Semester {{ $semester }}</option>
                    @endforeach
                </select>
                @error('semester', 'workspace')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
            </label>
            <label class="grid min-w-0 gap-1 text-sm font-semibold text-slate-700">
                Kelas
                <select name="code" x-model="code" class="{{ $control }}" required>
                    <option value="">Pilih kelas</option>
                    <template x-for="option in classMap[semester]" :key="option">
                        <option :value="option" x-text="option"></option>
                    </template>
                </select>
                @error('code', 'workspace')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
            </label>
            <button type="submit" class="{{ $button }} sm:mt-5" :disabled="!classMap[semester]?.includes(code)">Buka Ruang Kerja</button>
            @error('term_id', 'workspace')<p role="alert" class="text-sm text-red-700 sm:col-span-3">{{ $message }}</p>@enderror
        </form>
    @endif
</x-admin-layout>
