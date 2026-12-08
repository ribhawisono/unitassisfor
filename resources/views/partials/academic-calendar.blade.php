@php
    $years = $academicTimelines->pluck('academic_year')->unique()->values();
    $semesters = ['semua' => 'Semua', 'ganjil' => 'Gasal', 'genap' => 'Genap'];
    foreach ($academicTimelines->pluck('term')->unique() as $term) {
        $semesters[$term] ??= ucfirst(str_replace('_', ' ', $term));
    }
    $calendarRows = $academicTimelines->map(function ($row) {
        return [
            'id' => $row->id, 'year' => $row->academic_year, 'semester' => $row->term,
            'note' => $row->catatan_kaki, 'no' => $row->sort_order, 'date' => $row->date_label, 'title' => $row->title,
            'description' => $row->description, 'source' => $row->source_url,
        ];
    })->values();
@endphp
<section id="kalender-akademik" role="tabpanel" aria-labelledby="tab-kalender-akademik" x-cloak
         x-show="activeTab === 'kalender-akademik'" class="space-y-6"
         x-data="{
             rows: @js($calendarRows), years: @js($years),
             year: '', semester: 'ganjil', query: '', notice: '',
             init() {
                 const params = new URLSearchParams(location.search);
                 this.year = this.years.includes(params.get('tahun')) ? params.get('tahun') : this.years[0] || '';
                 this.semester = params.get('paritas') || this.rows.find(row => row.year === this.year)?.semester || 'ganjil';
                 if (!@js(array_keys($semesters)).includes(this.semester)) this.semester = 'ganjil';
                 this.query = params.get('agenda') || '';
             },
             get notes() {
                 return [...new Set(this.rows.filter(row => row.year === this.year && (this.semester === 'semua' || row.semester === this.semester)).map(row => row.note).filter(Boolean))];
             },
             get receipt() { return this.$receipts.calendarReceipt(this, @js($semesters)); },
             get visibleRows() {
                 const q = this.query.trim().toLocaleLowerCase('id');
                 return this.rows.filter(row => row.year === this.year && (this.semester === 'semua' || row.semester === this.semester) &&
                     [row.title, row.date, row.description].join(' ').toLocaleLowerCase('id').includes(q));
             },
             async share() {
                 const url = new URL(@js(route('academic.index')));
                 url.hash = 'kalender-akademik';
                 url.searchParams.set('tahun', this.year);
                 url.searchParams.set('paritas', this.semester);
                 if (this.query.trim()) url.searchParams.set('agenda', this.query.trim());
                 try {
                     await this.$writeClipboard(url.href);
                     this.notice = 'Berhasil tersalin';
                 } catch {
                     this.notice = 'Salin tautan ini: ' + url.href;
                 }
             }
         }">
    <header>
        <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Kalender Akademik Universitas Indraprasta PGRI</h2>
        <p class="mt-2 text-sm text-slate-600">Linimasa resmi perkuliahan, pengisian KRS, registrasi &amp; pelaksanaan ujian (UTS, UAS, UPM), serta libur akademik.</p>
    </header>
    <div class="flex flex-wrap items-end gap-3">
        <div class="inline-flex flex-wrap rounded-full bg-slate-100 p-1">
            @foreach ($semesters as $value => $label)
                <button type="button" @click="semester = @js($value)" :aria-pressed="semester === @js($value)"
                        :class="semester === @js($value) ? 'bg-[#334EAC] text-white' : 'text-slate-600'"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition-all duration-200">Semester {{ $label }}</button>
            @endforeach
        </div>
        <label class="grid gap-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun Akademik
            <select x-model="year" class="public-filter focus:border-[#334EAC] focus:ring-[#334EAC]/15">
                @forelse ($years as $year)
                    <option>{{ $year }}</option>
                @empty
                    <option value="">Belum tersedia</option>
                @endforelse
            </select>
        </label>
        <label class="min-w-0 grow"><span class="sr-only">Cari agenda akademik</span>
            <input x-model="query" type="search" placeholder="Cari agenda akademik..." class="public-filter focus:border-[#334EAC] focus:ring-[#334EAC]/15">
        </label>
        <button type="button" @click="share()" class="public-copy-button hover:-translate-y-0.5"><x-clipboard-icon /> Salin Link Kalender</button>
        <x-receipt-button />
    </div>
    <p role="status" x-show="notice" x-text="notice" class="break-all text-sm text-[#334EAC]"></p>
    <div class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div aria-hidden="true" class="absolute inset-x-0 top-0 h-1 origin-left scale-x-0 bg-[#334EAC] transition-transform duration-200 group-hover:scale-x-100"></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/80 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>@foreach (['No', 'Tanggal', 'Agenda / Kegiatan', 'Keterangan'] as $heading)<th scope="col" class="p-4">{{ $heading }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <template x-for="(row, index) in visibleRows" :key="row.id">
                        <tr class="transition-colors hover:bg-slate-50/90">
                            <td class="p-4" x-text="row.no || index + 1"></td>
                            <td class="p-4 text-slate-600" x-text="row.date"></td>
                            <td class="p-4 font-semibold text-slate-900"><span x-text="row.title"></span>
                                <template x-if="row.source"><a class="block text-xs text-[#334EAC] underline" :href="row.source">Sumber resmi</a></template>
                            </td>
                            <td class="p-4 text-slate-600" x-text="row.description || '—'"></td>
                        </tr>
                    </template>
                    <tr x-show="!visibleRows.length"><td colspan="4" class="p-6 text-center text-slate-600">Tidak ada agenda yang sesuai.</td></tr>
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-200 p-4 text-sm text-slate-600">
            <p>*Ujian Pengendali Mutu (UPM) susulan sesuai dengan syarat dan ketentuan yang berlaku.</p>
            <template x-for="note in notes" :key="note"><p x-show="note.replace(/^\*\s*/, '').trim() !== $el.parentNode.firstElementChild.textContent.slice(1)" x-text="note"></p></template>
        </footer>
    </div>
</section>
