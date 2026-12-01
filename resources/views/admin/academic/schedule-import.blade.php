@php
    $template = json_decode(\App\Services\AcademicScheduleImport::TEMPLATE, true, flags: JSON_THROW_ON_ERROR);
    $sampleSemester = $parity === 'ganjil' ? 5 : 6;
    $template['classes'][0]['semester'] = $sampleSemester;
    $template['classes'][0]['kelas'] = 'R'.$sampleSemester.'G';
    $template = json_encode($template, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    $report = session('scheduleImportReport');
    $reminder = $report ? \App\Services\AcademicSchedules::sksReminder($report['missing_sks']) : null;
@endphp
<section aria-labelledby="schedule-import-title" class="mb-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <h2 id="schedule-import-title" class="text-lg font-black text-slate-900">Import JSON</h2>
    <p class="mt-1 text-sm text-slate-600">Impor hingga {{ \App\Services\AcademicScheduleImport::MAX_ROWS }} jadwal ke periode aktif.</p>

    @if ($report !== null)
        <div role="status" class="mt-4 space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <h3 class="font-bold text-slate-900">Laporan Impor</h3>
            <p class="text-sm text-slate-700">{{ $report['saved'] }} jadwal disimpan · {{ $report['updated'] }} diperbarui · {{ $report['skipped'] }} dilewati · {{ count($report['invalid']) }} entri tidak valid</p>
            @if ($reminder)
                <p class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">{{ $reminder }}</p>
            @endif
            @foreach (['conflicts' => 'Jadwal Bentrok', 'invalid' => 'Entri Tidak Valid'] as $group => $label)
                @if ($report[$group] !== [])
                    <details open class="rounded-lg border border-slate-200 bg-white p-3 text-sm text-slate-800">
                        <summary class="cursor-pointer font-bold">{{ $label }}</summary>
                        <ul class="mt-2 max-h-72 space-y-2 overflow-y-auto break-words">
                            @foreach ($report[$group] as $item)
                                <li><strong>{{ $item['label'] }}</strong><br>{{ implode(' ', $item['reasons']) }}</li>
                            @endforeach>
                        </ul>
                    </details>
                @endif
            @endforeach
        </div>
    @endif

    <div class="mt-4" x-data="{
        status: '',
        template: @js($template),
        async copyTemplate() {
            try {
                await navigator.clipboard.writeText(this.template);
                this.status = 'Template JSON disalin.';
            } catch {
                this.$refs.preview.open = true;
                this.$refs.template.focus();
                this.$refs.template.select();
                this.status = document.execCommand('copy') ? 'Template JSON disalin.' : 'Template dipilih. Gunakan pintasan salin perangkat Anda.';
            }
        },
    }">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="copyTemplate()" class="{{ $button }}">Salin Template JSON</button>
            <span role="status" class="text-sm text-slate-700" x-text="status"></span>
        </div>
        <details x-ref="preview" class="mt-3 rounded-lg border border-slate-200 p-3">
            <summary class="cursor-pointer text-sm font-bold text-[#334EAC]">Lihat Template JSON</summary>
            <p class="mt-2 text-sm text-slate-600">Isi <code>jenis</code> pada baris jadwal dengan <code>praktikum</code> untuk jadwal lab. Baris tanpa jenis menggunakan <code>kuliah</code>. Jenis pada tingkat kelas adalah keterangan pada dokumen.</p>
            <p class="mt-2 break-words text-sm text-slate-600">Kolom tambahan per baris mencakup <code>kode_mata_kuliah</code>, <code>catatan</code>, <code>urutan</code>, <code>tanggal_sebelum_uts</code>, dan <code>tanggal_sesudah_uts</code>. Gunakan format YYYY-MM-DD untuk tanggal.</p>
            <textarea x-ref="template" aria-label="Template JSON" readonly rows="10" class="mt-3 w-full rounded-lg border border-slate-200 bg-slate-50 p-3 font-mono text-xs">{{ $template }}</textarea>
        </details>
    </div>

    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.academic.workspace.import') }}" class="mt-4 grid gap-4">
        @csrf
        <input type="hidden" name="import_term_id" value="{{ $term->id ?? '' }}">
        @foreach (['import_term_id', 'term_id'] as $field)
            @error($field, 'import')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
        @endforeach
        <fieldset class="grid gap-2 text-sm text-slate-700">
            <legend class="mb-2 font-bold text-slate-900">Jika jadwal sudah ada</legend>
            <label class="flex items-center gap-2">
                <input type="radio" name="conflict_mode" value="skip" @checked(old('conflict_mode', 'skip') !== 'overwrite')>
                Lewati jadwal yang sudah ada
            </label>
            <label class="flex items-center gap-2">
                <input type="radio" name="conflict_mode" value="overwrite" @checked(old('conflict_mode') === 'overwrite')>
                Timpa / perbarui jadwal yang sudah ada
            </label>
            <p class="text-xs text-slate-600">Mode timpa mencari kode atau nama mata kuliah pada kelas dan hari yang sama, lalu mencari jadwal yang waktunya bertumpang tindih jika mata kuliah belum ditemukan. Baris dengan lebih dari satu kecocokan atau bentrok lain dilewati.</p>
            @error('conflict_mode', 'import')<p role="alert" class="text-xs text-red-700">{{ $message }}</p>@enderror
        </fieldset>
        <label class="grid gap-1 text-sm font-semibold text-slate-700">
            Tempel JSON
            <textarea name="json" rows="10" spellcheck="false" class="{{ $control }} font-mono" maxlength="262144">{{ is_string(old('json')) ? old('json') : '' }}</textarea>
            @error('json', 'import')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
        </label>
        <label class="grid max-w-md gap-1 text-sm font-semibold text-slate-700">
            Atau pilih berkas JSON (maks. 256 KB)
            <input type="file" name="json_file" accept=".json,application/json" class="{{ $control }}">
            @error('json_file', 'import')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
        </label>
        <div><button class="{{ $button }}">Impor Jadwal</button></div>
    </form>
</section>
