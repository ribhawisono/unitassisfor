@php
    use App\Models\ExamSchedule;
    $primary = 'inline-flex min-h-11 items-center justify-center rounded-full bg-[#334EAC] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#293f8b]';
    $secondary = 'inline-flex min-h-11 items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-[#334EAC] hover:border-[#334EAC]';
    $card = 'min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5';
    $control = 'mt-1 block min-h-11 w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal focus:border-[#334EAC] focus:ring-[#334EAC]';
    $heading = 'text-lg font-black text-slate-900';
    $labels = ['jenis_ujian'=>'Jenis ujian', 'tahun_akademik'=>'Tahun akademik', 'exam_period'=>'Periode semester', 'semester'=>'Semester mata kuliah', 'prodi'=>'Program studi',
        'kategori_kelas'=>'Kategori kelas', 'kdmk'=>'KDMK', 'mata_kuliah'=>'Mata kuliah', 'metode'=>'Metode',
        'hari'=>'Hari', 'tanggal'=>'Tanggal', 'jam_mulai'=>'Jam mulai', 'jam_selesai'=>'Jam selesai',
        'lokasi_gedung'=>'Lokasi gedung', 'jumlah_peserta'=>'Jumlah peserta', 'ruang'=>'Ruang'];
    $choices = ['jenis_ujian'=>ExamSchedule::TYPES, 'kategori_kelas'=>ExamSchedule::CLASSES, 'metode'=>['Luring','Daring','Jadwal Tersendiri']];
    $types = ['tanggal'=>'date','jam_mulai'=>'time','jam_selesai'=>'time','jumlah_peserta'=>'number'];
    $required = ['jenis_ujian','tahun_akademik','exam_period','prodi','kategori_kelas','kdmk','mata_kuliah','metode'];
    $defaults = array_replace(array_fill_keys(array_keys($labels), ''), ['jenis_ujian'=>'UAS','exam_period'=>'Gasal','prodi'=>'Sistem Informasi','kategori_kelas'=>'Reguler','metode'=>'Luring']);
    $bag = collect(array_keys($errors->getBags()))->first(fn ($key) => preg_match('/^exam(Create|Edit[0-9]+)$/', $key));
    $editId = $bag && str_starts_with($bag, 'examEdit') ? (int) substr($bag, 7) : null;
    $initial = $bag ? array_replace($defaults, array_intersect_key(session()->getOldInput(), $defaults)) : $defaults;
@endphp
<x-admin-layout>
    <x-slot:head><title>Jadwal Ujian</title></x-slot:head>
    <div class="space-y-5" x-data="{
        entry: @js($initial), editing: @js((bool) $editId), action: @js($editId ? route('admin.exams.update', $editId) : route('admin.exams.store')),
        init() { if (@js((bool) $bag)) this.$nextTick(() => this.$refs.editor.showModal()); },
        openEditor(row = null, endpoint = null) {
            this.entry = row ?? @js($defaults);
            this.editing = Boolean(row);
            this.action = endpoint ?? @js(route('admin.exams.store'));
            this.$refs.editor.showModal();
        }
    }">
        <header class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div><p class="text-sm font-semibold text-slate-600">Akademik &amp; Perkuliahan</p><h1 class="mt-1 text-2xl font-black text-slate-900">Jadwal Ujian</h1></div>
            <button class="{{ $primary }} self-start" @click="openEditor()">+ Tambah Jadwal Manual</button>
        </header>
        @if (session('success'))<p role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</p>@endif
        <div class="grid gap-5 xl:grid-cols-2">
            <section class="{{ $card }}" x-data="{ feedback: '', timer: null, async copy() {
                try { await navigator.clipboard.writeText(this.$refs.template.textContent); this.feedback = 'Tersalin!'; }
                catch { this.feedback = 'Pilih dan salin teks template secara manual.'; }
                clearTimeout(this.timer); this.timer = setTimeout(() => this.feedback = '', 3000);
            } }">
                <h2 class="{{ $heading }}">Template JSON (Untuk Konversi Jadwal via AI)</h2>
                <p class="my-2 text-sm text-slate-600">Sertakan template ini bersama PDF atau foto jadwal. Periksa hasil konversi sebelum mengimpor.</p>
                <pre class="mb-3 max-h-64 overflow-auto rounded-lg bg-slate-50 p-3 text-xs"><code x-ref="template">{
  "jenis_ujian": "UAS",
  "tahun_akademik": "2026/2027",
  "semester": "Gasal",
  "prodi": "Sistem Informasi",
  "jadwal": [
    {
      "kategori_kelas": "Reguler",
      "lokasi_gedung": "Gedung 6",
      "hari": "Rabu",
      "tanggal": "2027-01-06",
      "jam_mulai": "08:00",
      "jam_selesai": "10:00",
      "kdmk": "KB33B783",
      "mata_kuliah": "Audit Sistem Informasi",
      "jumlah_peserta": 30,
      "metode": "Luring",
      "ruang": "6.3-3 (30)"
    },
    {
      "kategori_kelas": "Sore (Karyawan A)",
      "lokasi_gedung": null,
      "hari": "Rabu",
      "tanggal": "2027-01-06",
      "jam_mulai": "18:00",
      "jam_selesai": "20:00",
      "kdmk": "KB33B783",
      "mata_kuliah": "Audit Sistem Informasi",
      "jumlah_peserta": 25,
      "metode": "Daring",
      "ruang": "DARING"
    }
  ]
}</code></pre>
                <button class="{{ $secondary }}" @click="copy()">Salin Template JSON</button>
                <span role="status" class="ml-2 text-sm" x-text="feedback"></span>
            </section>
            <form action="{{ route('admin.exams.import') }}" method="post" enctype="multipart/form-data" class="{{ $card }} space-y-3">
                @csrf
                <h2 class="{{ $heading }}">Import JSON</h2>
                @foreach ($errors->default->all() as $message)<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@endforeach
                <label class="block text-sm font-bold">Tempel JSON<textarea class="{{ $control }} font-mono" rows="5" name="json">{{ old('json') }}</textarea></label>
                <label class="block text-sm font-bold">Atau unggah berkas JSON<input class="{{ $control }} file:mr-3 file:rounded-full file:bg-slate-100 file:px-3 file:py-1 file:font-semibold" type="file" name="file" accept=".json,application/json"></label>
                <label class="block text-sm"><input type="checkbox" name="replace_existing" value="1" @checked(old('replace_existing'))> Timpa jadwal lama hanya untuk kelas yang tercantum dalam impor ini</label>
                <button class="{{ $primary }}">Import JSON</button>
            </form>
        </div>
        <section class="{{ $card }}">
            <h2 class="{{ $heading }}">Daftar Jadwal Ujian</h2>
            <form class="my-4 flex flex-wrap items-end gap-3">
                <label class="text-sm font-bold">Jenis ujian<select class="{{ $control }}" name="jenis"><option value="">Semua</option>
                    @foreach (ExamSchedule::TYPES as $type)<option @selected(request('jenis') === $type)>{{ $type }}</option>@endforeach
                </select></label><button class="{{ $secondary }}">Terapkan</button>
            </form>
            <div class="overflow-x-auto rounded-xl border border-slate-200"><table class="w-full min-w-[620px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600"><tr>
                    @foreach (['Mata kuliah','Periode ujian','Kelas','Tanggal','Aksi'] as $column)<th scope="col" class="p-3">{{ $column }}</th>@endforeach
                </tr></thead><tbody class="divide-y divide-slate-200">
                @forelse ($exams as $exam)
                    @php
                        $values = $exam->only(array_keys($labels));
                        $automatic = $resolver->resolve($exam->mata_kuliah, $exam->kdmk);
                        $values['semester'] = $exam->semester === $automatic ? '' : ($exam->semester ?? '');
                        $values['tanggal'] = $exam->tanggal?->format('Y-m-d');
                    @endphp
                    <tr><td class="p-3"><strong>{{ $exam->mata_kuliah }}</strong><p>{{ $exam->kdmk }} @if($sem = $exam->semester ?? $automatic) · Sem {{ $sem }} @endif</p></td>
                        <td class="p-3">{{ $exam->jenis_ujian }} · {{ $exam->exam_period }} {{ $exam->tahun_akademik }}</td>
                        <td class="p-3">{{ $exam->kategori_kelas }}</td><td class="p-3">{{ $exam->tanggal?->format('d/m/Y') ?? '—' }}</td>
                        <td class="p-3"><div class="flex items-center gap-3">
                            <button class="font-bold text-[#334EAC]" @click="openEditor(@js($values), @js(route('admin.exams.update', $exam)))">Edit</button>
                            <form method="post" action="{{ route('admin.exams.destroy', $exam) }}" onsubmit="return confirm('Hapus jadwal ujian ini?')">@csrf @method('DELETE')<button class="font-bold text-red-700">Hapus</button></form>
                        </div></td>
                    </tr>
                @empty <tr><td colspan="5" class="p-5 text-center text-slate-600">Belum ada jadwal ujian.</td></tr> @endforelse
                </tbody></table></div>
            {{ $exams->links() }}
        </section>
        <dialog x-ref="editor" aria-labelledby="exam-editor-title" class="fixed inset-0 m-auto max-h-[90dvh] w-[min(42rem,94vw)] overflow-auto rounded-xl bg-white p-5 shadow-xl backdrop:bg-slate-900/60">
            <form method="post" :action="action">
                @csrf
                <template x-if="editing"><input type="hidden" name="_method" value="PUT"></template>
                <h2 id="exam-editor-title" class="{{ $heading }}" x-text="editing ? 'Edit Jadwal Ujian' : 'Tambah Jadwal Manual'"></h2>
                @if ($bag)
                    <div role="alert" class="my-3 rounded-lg bg-red-50 p-3 text-sm text-red-700" x-show="action === @js($editId ? route('admin.exams.update', $editId) : route('admin.exams.store'))">
                        @foreach ($errors->getBag($bag)->all() as $message)<p>{{ $message }}</p>@endforeach
                    </div>
                @endif
                <div class="my-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($labels as $key => $label)
                        <label class="block text-sm font-bold">{{ $label }}
                            @if ($key === 'semester')
                                <select class="{{ $control }}" name="semester" x-model="entry.semester">
                                    <option value="">Otomatis dari Kurikulum</option>
                                    @foreach(range(1, 8) as $number)<option value="{{ $number }}">Semester {{ $number }}</option>@endforeach
                                </select>
                            @elseif (isset($choices[$key]))
                                <select class="{{ $control }}" name="{{ $key }}" x-model="entry.{{ $key }}" required>
                                    @foreach ($choices[$key] as $option)<option>{{ $option }}</option>@endforeach
                                </select>
                            @elseif ($key === 'ruang')
                                <textarea class="{{ $control }}" name="ruang" x-model="entry.ruang" maxlength="16000"></textarea>
                            @else
                                <input class="{{ $control }}" type="{{ $types[$key] ?? 'text' }}" name="{{ $key }}" x-model="entry.{{ $key }}" @required(in_array($key, $required)) @if($key === 'jumlah_peserta') min="0" max="4294967295" @endif @if($key === 'tahun_akademik') placeholder="2026/2027" @endif>
                            @endif
                        </label>
                    @endforeach
                </div>
                <div class="flex justify-end gap-2"><button type="button" class="{{ $secondary }}" @click="$refs.editor.close()">Batal</button><button class="{{ $primary }}">Simpan</button></div>
            </form>
        </dialog>
    </div>
</x-admin-layout>
