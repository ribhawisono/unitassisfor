<section id="jadwal-ujian" role="tabpanel" aria-labelledby="tab-jadwal-ujian" x-cloak
    x-show="activeTab === 'jadwal-ujian' && search === ''" class="min-w-0 space-y-5 [overflow-wrap:anywhere]"
    x-data="{
        catalog: @js($examCatalog), jenis: @js($examType), kelas: @js($examClass), term: '', semester: '', notice: '', copied: null, timer: null,
        init() {
            if (this.activeTab === 'jadwal-ujian') {
                const params = new URLSearchParams(location.search);
                this.term = params.get('q') ?? '';
                this.semester = params.get('semester') ?? '';
            }
            for (const field of ['jenis', 'kelas', 'semester', 'term']) this.$watch(field, () => this.sync());
            this.$watch('activeTab', () => this.sync());
            this.sync();
        },
        sync() {
            if (this.activeTab !== 'jadwal-ujian') return;
            const url = new URL(location.href);
            if (!this.semesters.includes(Number(this.semester))) this.semester = '';
            for (const key of ['open', 'mode', 'hari', 'cari']) url.searchParams.delete(key);
            for (const [key, value] of Object.entries({semester:this.semester, q:this.term.trim()})) {
                if (value) url.searchParams.set(key, value);
                else url.searchParams.delete(key);
            }
            for (const [key, value] of Object.entries({tab:'jadwal-ujian', jenis:this.jenis, kelas:this.kelas})) url.searchParams.set(key, value);
            history.replaceState(null, '', url);
        },
        rowsFor(category) {
            const key = category.trim().toLowerCase();
            return (this.catalog[this.jenis]?.rows ?? []).filter(row => row.kelas.trim().toLowerCase() === key);
        },
        get receipt() { return this.$receipts.examReceipt(this); },
        get semesters() {
            return [...new Set(this.rowsFor(this.kelas).map(row => row.semester).filter(Boolean))].sort((a,b) => a-b);
        },
        get visibleRows() {
            const query = this.term.trim().toLowerCase();
            return this.rowsFor(this.kelas).filter(row => (!this.semester || row.semester === Number(this.semester)) && (row.course + ' ' + row.code).toLowerCase().includes(query));
        },
        get buildings() {
            return [...new Set(this.visibleRows.filter(row => row.method !== 'Daring').map(row => row.building).filter(Boolean))].join(' · ');
        },
        get days() {
            const days = new Map();
            for (const row of this.visibleRows) {
                if (!days.has(row.day)) days.set(row.day, []);
                days.get(row.day).push(row);
            }
            return Array.from(days, ([day, rows]) => ({day, rows}));
        },
        async copy(text, key) {
            try {
                await this.$writeClipboard(text);
                this.copied = key;
                this.notice = 'Berhasil tersalin';
            } catch {
                this.copied = null;
                clearTimeout(this.timer);
                window.prompt('Penyalinan diblokir. Salin teks berikut secara manual.', text);
                this.notice = '';
                return;
            }
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.notice = ''; this.copied = null; }, 3500);
        },
        info(row) {
            return [row.course + ' (' + row.code + ')', row.day, row.slot, [row.method, row.building, ...row.rooms].filter(Boolean).join(' · ')].join('\n');
        }
    }">
    @php
        $track = 'inline-flex max-w-full items-stretch gap-1 rounded-full bg-slate-100 p-1';
        $pill = 'min-w-0 cursor-pointer rounded-full px-3 py-2 text-sm font-bold transition-all duration-200 active:scale-[0.98] focus-visible:ring-2 focus-visible:ring-[#334EAC] motion-reduce:transition-none';
    @endphp
    <div class="flex flex-wrap items-center gap-3">
        <div role="group" aria-label="Jenis ujian" class="{{ $track }}">
            @foreach (\App\Models\ExamSchedule::TYPES as $type)
                <button class="{{ $pill }}" :class="jenis === '{{ $type }}' ? 'bg-[#334EAC] text-white shadow-md' : 'text-slate-600'" :aria-pressed="jenis === '{{ $type }}'" @click="jenis = '{{ $type }}'">{{ $type }}</button>
            @endforeach
        </div>
    </div>
    <div class="flex flex-col items-start gap-3 lg:flex-row lg:flex-wrap lg:items-center">
        <div role="group" aria-label="Kategori kelas" class="lg:h-11 {{ $track }}">
            @foreach (\App\Models\ExamSchedule::CLASSES as $class)
                <button class="{{ $pill }}" :class="kelas === '{{ $class }}' ? 'bg-[#334EAC] text-white shadow-md' : 'text-slate-600'" :aria-pressed="kelas === '{{ $class }}'" @click="kelas = '{{ $class }}'">{{ $class }} (<span x-text="rowsFor('{{ $class }}').length"></span>)</button>
            @endforeach
        </div>
        <label class="relative block w-full lg:w-auto">
            <span class="sr-only">Semester</span>
            <select x-model="semester" class="public-filter appearance-none pr-10">
                <option value="">Semua Semester</option>
                <template x-for="number in semesters" :key="number"><option :value="number" :selected="String(number) === semester" x-text="'Semester ' + number"></option></template>
            </select>
            <svg aria-hidden="true" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-500" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m5 7.5 5 5 5-5"/></svg>
        </label>
        <input type="search" x-model="term" aria-label="Cari mata kuliah atau KDMK" placeholder="Cari mata kuliah atau KDMK..." class="public-filter lg:w-80">
        <button type="button" @click="sync(); copy(location.href, 'link')" class="h-11 public-copy-button">
            <x-clipboard-icon />
            <span x-text="copied === 'link' ? 'Berhasil tersalin' : 'Salin Link Jadwal'">Salin Link Jadwal</span>
        </button>
        <x-receipt-button />
    </div>
    <header class="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-[#334EAC] p-6 text-white shadow-lg shadow-[#334EAC]/20">
        <div class="space-y-1">
            <h2 class="text-xl font-black" x-text="[jenis, catalog[jenis]?.period].filter(Boolean).join(' · ')"></h2>
            <p class="text-sm font-semibold text-blue-100" x-show="buildings" x-text="buildings"></p>
        </div>
        <span class="rounded-full bg-white px-3 py-1 text-sm font-bold text-[#334EAC]" x-text="visibleRows.length + ' mata kuliah'"></span>
    </header>
    <p role="status" x-show="notice" x-text="notice" class="pointer-events-none fixed bottom-5 right-5 z-50 max-w-[85vw] rounded-xl bg-slate-900 p-3 text-white"></p>
    <p x-show="!days.length" class="rounded-3xl border border-slate-200 bg-white p-6 text-center text-sm font-bold text-slate-500">Tidak ada jadwal yang sesuai.</p>
    <template x-for="day in days" :key="day.day">
        <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-center gap-3 border-b border-slate-200 bg-slate-100 px-5 py-4 text-[#334EAC]">
                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 11h18"/></svg>
                <h3 x-text="day.day" class="flex-1 text-lg font-black"></h3>
                <span class="rounded-full bg-white px-3 py-1 text-xs font-bold" x-text="day.rows.length + ' mata kuliah'"></span>
            </header>
            <div class="grid gap-4 p-4 sm:p-5 lg:grid-cols-2">
                <template x-for="row in day.rows" :key="row.id">
                    <section class="group relative overflow-hidden rounded-xl bg-white border border-slate-200 p-5 flex flex-col gap-4 transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC]">
                        <span aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 origin-left scale-x-0 border-t-4 border-[#334EAC] transition-transform duration-300 group-hover:scale-x-100"></span>
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <strong x-text="row.slot"></strong>
                            <span class="text-slate-500" x-text="row.method"></span>
                            <button type="button" class="ml-auto text-xs font-semibold text-slate-600 hover:underline" @click="copy(info(row), row.id)" x-text="copied === row.id ? 'Berhasil tersalin' : 'Salin Info'">Salin Info</button>
                        </div>
                        <div>
                            <h4 class="text-base font-semibold text-slate-900 transition-colors group-hover:text-[#334EAC]" x-text="row.course"></h4>
                            <p class="text-xs text-slate-500" x-text="[row.code, row.semester && 'Semester ' + row.semester].filter(Boolean).join(' · ')"></p>
                        </div>
                        <div x-show="row.method === 'Luring'" class="flex flex-wrap gap-2">
                            <template x-for="(room, i) in row.rooms" :key="i"><span class="rounded-lg border border-slate-200 px-2 py-1 text-xs" x-text="room.replace(/\s*\(\d+\)$/, '')"></span></template>
                        </div>
                        <p x-show="row.method === 'Daring'" class="text-sm text-slate-500">Ujian Online / E-Learning</p>
                    </section>
                </template>
            </div>
        </article>
    </template>
</section>
