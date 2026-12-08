<section aria-labelledby="archive-heading" class="space-y-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <h2 id="archive-heading" class="text-lg font-black text-slate-900">Arsip Periode</h2>

    @foreach ($errors->restore->all() as $message)
        <p role="alert" class="rounded-lg border border-rose-500/25 bg-rose-500/10 p-3 text-sm font-semibold text-rose-300">{{ $message }}</p>
    @endforeach

    @if (! $archivedPeriod)
        <p class="text-sm text-slate-700">Belum ada periode yang diarsipkan.</p>
    @else
        <div class="flex flex-wrap items-end justify-between gap-4">
            <form method="GET" action="{{ $scheduleUrl }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="panel" value="archive">
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    Periode arsip
                    <select name="period" class="{{ $control }}">
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}" @selected($archivedPeriod->id === $period->id)>{{ ucfirst($period->term) }} · {{ $period->academic_year }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-bold text-[#334EAC] hover:border-[#334EAC]">Buka Arsip</button>
            </form>

            <div x-data="{}">
                <button type="button" @click="$refs.restore.showModal()" class="{{ $button }}">Pulihkan Periode Ini</button>
                <dialog x-ref="restore" aria-labelledby="restore-heading" aria-describedby="restore-impact" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl bg-white p-5 text-slate-900 shadow-xl backdrop:bg-slate-950/60 sm:p-6">
                    <h3 id="restore-heading" class="text-lg font-black">Pulihkan {{ ucfirst($archivedPeriod->term) }} {{ $archivedPeriod->academic_year }}?</h3>
                    <div id="restore-impact" class="mt-3 space-y-2 text-sm leading-relaxed text-slate-700">
                        <p>Kelas dan jadwal periode ini akan kembali aktif di admin dan halaman publik.</p>
                        @if ($term)
                            <p>Periode {{ ucfirst($term->term) }} {{ $term->academic_year }} beserta jadwalnya akan tersimpan di Arsip Periode.</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('admin.academic.workspace.restore', $archivedPeriod->id) }}" class="mt-5 flex flex-wrap justify-end gap-2">
                        @csrf
                        <input type="hidden" name="term_id" value="{{ $term->id ?? '' }}">
                        <button type="button" autofocus @click="$refs.restore.close()" class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-bold text-slate-700">Batal</button>
                        <button type="submit" name="restore_confirmed" value="1" class="{{ $button }}">Pulihkan Periode Ini</button>
                    </form>
                </dialog>
            </div>
        </div>

        <form method="GET" action="{{ $scheduleUrl }}"
              x-data="{ semester: @js((string) ($semester ?: '')), classId: @js((string) ($classId ?: '')) }"
              class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end">
            <input type="hidden" name="panel" value="archive">
            <input type="hidden" name="period" value="{{ $archivedPeriod->id }}">
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Semester
                <select name="archive_semester" x-model="semester" @change="classId = ''" class="{{ $control }}">
                    <option value="">Semua semester</option>
                    @foreach ($semesters as $option)
                        <option value="{{ $option }}" @selected($semester === (int) $option)>Semester {{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                Kelas
                <select name="archive_class" x-model="classId" class="{{ $control }}">
                    <option value="">Semua kelas</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" data-semester="{{ $class->semester }}"
                                :hidden="semester !== '' && $el.dataset.semester !== semester"
                                :disabled="semester !== '' && $el.dataset.semester !== semester"
                                @selected($classId === (int) $class->id)>{{ $class->code }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rounded-full border border-slate-300 bg-white px-5 py-2.5 text-sm font-bold text-[#334EAC] hover:border-[#334EAC]">Terapkan Filter</button>
        </form>

        <div class="max-w-full overflow-x-auto rounded-xl border border-slate-200" role="region" aria-label="Jadwal {{ ucfirst($archivedPeriod->term) }} {{ $archivedPeriod->academic_year }}" tabindex="0">
            <table class="w-full min-w-[680px] text-left text-sm text-slate-800">
                <thead class="bg-slate-50 text-xs font-bold text-slate-700">
                    <tr>
                        @foreach (['Mata Kuliah', 'Kelas', 'Hari & Waktu', 'Dosen', 'Ruang', 'SKS', 'Jenis'] as $heading)
                            <th scope="col" class="p-3">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($archivedRows as $row)
                        <tr class="align-top">
                            <th scope="row" class="max-w-xs break-words p-3 font-bold">{{ $row->course_name }}</th>
                            <td class="whitespace-nowrap p-3"><strong>{{ $row->class_code }}</strong><br>Semester {{ $row->semester }}</td>
                            <td class="whitespace-nowrap p-3">{{ $row->weekday }}<br>{{ substr($row->starts_at, 0, 5) }}–{{ substr($row->ends_at, 0, 5) }}</td>
                            <td class="max-w-xs break-words p-3">{{ $row->lecturer ?: '—' }}</td>
                            <td class="p-3">{{ $row->room ?: '—' }}</td>
                            <td class="p-3">{{ $row->sks ?? '—' }}</td>
                            <td class="p-3">{{ ucfirst($row->type) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-8 text-center text-slate-600">Tidak ada jadwal untuk pilihan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $archivedRows->links() }}
    @endif
</section>
