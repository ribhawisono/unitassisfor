<section id="jadwal-ujian" role="tabpanel" aria-labelledby="tab-jadwal-ujian" x-cloak
    x-show="activeTab === 'jadwal-ujian' && search === ''" class="min-w-0 space-y-5 [overflow-wrap:anywhere]"
    x-data="{
        catalog: @js($examCatalog), jenis: @js($examType), kelas: @js($examClass), term: '', notice: '', timer: null,
        init() {
            this.$watch('jenis', () => this.sync());
            this.$watch('kelas', () => this.sync());
            this.$watch('activeTab', () => this.sync());
            this.sync();
        },
        sync() {
            if (this.activeTab !== 'jadwal-ujian') return;
            const url = new URL(location.href);
            url.searchParams.delete('open');
            for (const [key, value] of Object.entries({tab:'jadwal-ujian', jenis:this.jenis, kelas:this.kelas})) url.searchParams.set(key, value);
            history.replaceState(null, '', url);
        },
        get days() {
            const days = new Map();
            for (const row of this.catalog[this.jenis]?.rows ?? []) {
                const text = (row.course + ' ' + row.code).toLowerCase();
                if (row.kelas !== this.kelas || !text.includes(this.term.trim().toLowerCase())) continue;
                if (!days.has(row.day)) days.set(row.day, new Map());
                const slots = days.get(row.day);
                if (!slots.has(row.slot)) slots.set(row.slot, []);
                slots.get(row.slot).push(row);
            }
            return Array.from(days, ([day, slots]) => ({day, slots:Array.from(slots, ([time, rows]) => ({time, rows}))}));
        },
        async copy(text) {
            try { await navigator.clipboard.writeText(text); this.notice = 'Berhasil disalin.'; }
            catch { this.notice = 'Gagal menyalin. Pilih dan salin teks secara manual.'; }
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.notice = '', 3500);
        },
        info(row) {
            return [row.course + ' (' + row.code + ')', row.day, row.slot, [row.method, row.building, ...row.rooms].filter(Boolean).join(' · ')].join('\n');
        }
    }">
    <div class="flex flex-wrap items-center gap-2">
        @foreach (\App\Models\ExamSchedule::TYPES as $type)
            <button class="rounded-full border px-4 py-2" :class="jenis === '{{ $type }}' && 'bg-[#334EAC] text-white'" :aria-pressed="jenis === '{{ $type }}'" @click="jenis = '{{ $type }}'">{{ $type }}</button>
        @endforeach
        <strong x-text="catalog[jenis]?.period"></strong>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @foreach (\App\Models\ExamSchedule::CLASSES as $class)
            <button class="rounded-xl border px-3 py-2" :aria-pressed="kelas === '{{ $class }}'" :class="kelas === '{{ $class }}' && 'border-[#334EAC] text-[#334EAC]'" @click="kelas = '{{ $class }}'">{{ $class }}</button>
        @endforeach
        <input type="search" x-model="term" aria-label="Cari mata kuliah atau KDMK" placeholder="Cari mata kuliah atau KDMK" class="max-w-full rounded-xl border p-2">
        <button @click="sync(); copy(location.href)" class="font-bold text-[#334EAC]">Salin Link Jadwal</button>
    </div>
    <p role="status" x-show="notice" x-text="notice" class="fixed bottom-5 right-5 z-50 max-w-[85vw] rounded-xl bg-slate-900 p-3 text-white" @click="notice = ''"></p>
    <p x-show="!days.length">Tidak ada jadwal yang sesuai.</p>
    <template x-for="day in days" :key="day.day">
        <article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4">
            <h2 x-text="day.day" class="text-lg font-bold"></h2>
            <template x-for="slot in day.slots" :key="slot.time">
                <section class="space-y-2"><h3 x-text="slot.time" class="font-semibold text-[#334EAC]"></h3>
                    <template x-for="row in slot.rows" :key="row.id">
                        <div class="space-y-2 rounded-xl bg-slate-50 p-3">
                            <h4 class="font-bold" x-text="row.course"></h4>
                            <div class="flex flex-wrap gap-2 text-sm">
                                <span class="rounded-full bg-white px-2" x-text="row.code"></span>
                                <strong x-text="row.method.toUpperCase()"></strong>
                                <span x-text="row.building"></span><span x-show="row.count !== null" x-text="row.count + ' peserta'"></span>
                            </div>
                            <div class="flex flex-wrap gap-2"><template x-for="(room, i) in row.rooms" :key="i"><span class="max-w-full rounded-full border px-2 text-sm" x-text="room"></span></template></div>
                            <button class="text-sm font-semibold text-[#334EAC]" @click="copy(info(row))">Salin Info</button>
                        </div>
                    </template>
                </section>
            </template>
        </article>
    </template>
</section>
