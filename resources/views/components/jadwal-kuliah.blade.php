@php
    $jadwalPath = base_path('data/jadwal.json');
    $jadwalData = file_exists($jadwalPath) ? json_decode(file_get_contents($jadwalPath), true) : [];
    $jadwalData['kelas'] = $jadwalData['kelas'] ?? [];
@endphp

<section x-show="search === '' && activeTab === 'jadwal'" x-transition x-cloak id="jadwal" role="tabpanel" aria-labelledby="tab-jadwal" class="space-y-6"
         x-data="jadwalKuliah(@js($jadwalData))"
         @jadwal-cari.window="terima($event.detail)"
         @tab-berubah.window="tabBerubah($event.detail)">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="inline-flex w-full sm:w-auto p-1 rounded-xl bg-slate-100" role="tablist" aria-label="Jenis jadwal">
            <button type="button" role="tab" @click="setMode('kuliah')"
                    :aria-selected="mode === 'kuliah'"
                    :class="mode === 'kuliah' ? 'bg-white text-[#334EAC] shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="flex-1 sm:flex-none px-5 py-2.5 rounded-lg text-sm font-bold transition-colors">
                Jadwal Kuliah
            </button>
            <button type="button" role="tab" @click="setMode('praktikum')"
                    :aria-selected="mode === 'praktikum'"
                    :class="mode === 'praktikum' ? 'bg-white text-[#334EAC] shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="flex-1 sm:flex-none px-5 py-2.5 rounded-lg text-sm font-bold transition-colors">
                Jadwal Praktikum Lab
            </button>
        </div>

        <button type="button" @click="salinLink()"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-sm font-semibold text-[#334EAC] hover:border-[#334EAC] transition-colors">
            <svg x-show="tersalin" x-cloak aria-hidden="true" class="inline-block h-6 w-6 shrink-0 align-middle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg><span x-text="tersalin ? 'Link tersalin' : 'Salin link jadwal ini'"></span>
        </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <label class="flex flex-col gap-1.5">
            <span class="text-xs font-bold text-slate-600">Semester</span>
            <select x-model="semester" @change="normalize(); simpan()"
                    class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-900 focus:outline-none focus:border-[#334EAC]">
                <template x-for="s in semesterOptions" :key="s">
                    <option :value="s" x-text="'Semester ' + s"></option>
                </template>
            </select>
        </label>

        <label class="flex flex-col gap-1.5">
            <span class="text-xs font-bold text-slate-600">Kelas</span>
            <select x-model="kelas" @change="simpan()"
                    class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-900 focus:outline-none focus:border-[#334EAC]">
                <template x-for="k in kelasOptions" :key="k">
                    <option :value="k" x-text="'Kelas ' + k"></option>
                </template>
            </select>
        </label>

        <label class="flex flex-col gap-1.5">
            <span class="text-xs font-bold text-slate-600">Cari mata kuliah atau dosen (semua kelas)</span>
            <input type="text" x-model="cari" @input="tulisUrl(true)" placeholder="Contoh: Pemrograman Web"
                   class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-900 focus:outline-none focus:border-[#334EAC]">
        </label>
    </div>

    <div class="flex flex-wrap gap-2" role="group" aria-label="Filter hari">
        <button type="button" @click="pilihHari('')"
                :class="hari === '' ? 'bg-[#334EAC] text-white border-[#334EAC]' : 'bg-white text-slate-700 border-slate-200 hover:border-[#334EAC]'"
                class="px-4 py-2 rounded-lg border text-sm font-semibold transition-colors">
            Semua hari
        </button>
        <template x-for="h in hariList" :key="h">
            <button type="button" @click="pilihHari(h)"
                    :class="hari === h ? 'bg-[#334EAC] text-white border-[#334EAC]' : 'bg-white text-slate-700 border-slate-200 hover:border-[#334EAC]'"
                    class="px-4 py-2 rounded-lg border text-sm font-semibold transition-colors"
                    x-text="h"></button>
        </template>
    </div>

    {{-- PENCARIAN LINTAS KELAS --}}
    <div x-show="cariAktif" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-semibold text-slate-600">
                <span x-text="hasilCari.length"></span> hasil untuk "<span x-text="cari"></span>" di semua semester dan kelas
            </p>
            <button type="button" @click="cari = ''; tulisUrl(true)" class="text-sm font-semibold text-[#334EAC] hover:text-[#072B63]">
                Hapus pencarian
            </button>
        </div>

        <template x-if="hasilCari.length === 0">
            <div class="p-10 text-center bg-white rounded-xl border border-slate-200">
                <p class="text-sm font-bold text-slate-900">Tidak ada hasil yang cocok.</p>
                <p class="text-sm text-slate-600 mt-1">Coba kata kunci lain atau ubah filter hari.</p>
            </div>
        </template>

        <template x-for="(item, idx) in hasilCari" :key="'h-' + idx">
            <article class="relative overflow-hidden rounded-xl bg-white border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center gap-4 transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC]">
                <div class="sm:w-44 shrink-0 space-y-2">
                    <p class="text-sm font-black text-[#334EAC]" x-text="item.mulai + ' - ' + item.selesai"></p>
                    <p class="text-xs font-semibold text-slate-600" x-text="item.hari + ' · Semester ' + item.semester + ' · Kelas ' + item.kelas"></p>
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-base font-bold text-slate-900 leading-snug" x-text="item.mata_kuliah"></h4>
                    <p class="text-sm text-slate-600 mt-1" x-show="item.dosen" x-text="item.dosen"></p>
                </div>
            </article>
        </template>
    </div>

    <p class="text-sm font-semibold text-slate-600" x-show="!cariAktif && aktif">
        <span x-text="'Semester ' + semester + ' · Kelas ' + kelas"></span>
    </p>

    <template x-if="!aktif && !cariAktif">
        <div class="p-10 text-center bg-white rounded-xl border border-slate-200 space-y-3">
            <p class="text-sm font-bold text-slate-900">Jadwal untuk kelas ini belum tersedia.</p>
            <p class="text-sm text-slate-600">Pilih semester atau kelas lain, atau hubungi pengurus Unitas SI.</p>
            <a :href="kontakWa" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 text-sm font-semibold text-[#334EAC] hover:text-[#072B63] transition-colors">
                Hubungi pengurus via WhatsApp <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </template>

    {{-- MODE: KULIAH PER KELAS --}}
    <div x-show="!cariAktif && aktif && mode === 'kuliah'" class="space-y-6">
        <template x-if="aktif && aktif.kuliah.length === 0">
            <div class="p-10 text-center bg-white rounded-xl border border-slate-200 space-y-3">
                <p class="text-sm font-bold text-slate-900">Jadwal kuliah kelas ini sedang disiapkan pengurus.</p>
                <p class="text-sm text-slate-600">Cek lagi nanti, atau tanyakan langsung ke pengurus Unitas SI.</p>
            </div>
        </template>

        <template x-if="aktif && aktif.kuliah.length > 0 && kuliahGrup.length === 0">
            <div class="p-10 text-center bg-white rounded-xl border border-slate-200">
                <p class="text-sm font-bold text-slate-900">Tidak ada kuliah yang cocok dengan filter hari ini.</p>
                <p class="text-sm text-slate-600 mt-1">Pilih "Semua hari" untuk melihat semua jadwal.</p>
            </div>
        </template>

        <template x-for="g in kuliahGrup" :key="'k-' + g.hari">
            <div class="space-y-3">
                <div class="flex items-baseline justify-between gap-3 border-b border-slate-200 pb-2">
                    <h3 class="text-lg font-black text-slate-900" x-text="g.hari"></h3>
                    <span class="text-xs font-semibold text-slate-600" x-text="g.items.length + ' kuliah'"></span>
                </div>

                <template x-for="(item, idx) in g.items" :key="'k-' + g.hari + '-' + idx">
                    <article class="group relative overflow-hidden rounded-xl bg-white border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center gap-4 transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC]">
                        <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>

                        <div class="relative z-10 sm:w-44 shrink-0 space-y-2">
                            <p class="text-sm font-black text-[#334EAC]" x-text="item.mulai + ' - ' + item.selesai"></p>
                            <span x-show="item.ruang"
                                  class="inline-flex px-2.5 py-1 rounded-md bg-[#072B63] text-white text-xs font-bold"
                                  x-text="item.ruang"></span>
                        </div>

                        <div class="relative z-10 flex-1 min-w-0">
                            <h4 class="text-base font-bold text-slate-900 leading-snug transition-colors group-hover:text-[#334EAC]" x-text="item.mata_kuliah"></h4>
                            <p class="text-sm text-slate-600 mt-1" x-show="item.dosen" x-text="item.dosen"></p>
                        </div>

                        <div class="relative z-10 flex items-center gap-3 sm:flex-col sm:items-end">
                            <span x-show="item.sks"
                                  class="text-xs font-bold px-2.5 py-1 rounded-md border border-slate-300 text-slate-700"
                                  x-text="item.sks + ' SKS'"></span>
                            <span x-show="statusOf(item)"
                                  class="text-xs font-semibold text-[#334EAC]"
                                  x-text="statusOf(item)"></span>
                        </div>
                    </article>
                </template>
            </div>
        </template>
    </div>

    {{-- MODE: PRAKTIKUM PER KELAS --}}
    <div x-show="!cariAktif && aktif && mode === 'praktikum'" class="space-y-6">
        <template x-if="aktif && aktif.praktikum.length === 0">
            <div class="p-10 text-center bg-white rounded-xl border border-slate-200 space-y-3">
                <p class="text-sm font-bold text-slate-900">Jadwal praktikum kelas ini belum tersedia.</p>
                <p class="text-sm text-slate-600">Cek lagi nanti, atau tanyakan langsung ke pengurus Unitas SI.</p>
            </div>
        </template>

        <template x-if="aktif && aktif.praktikum.length > 0 && praktikumGrup.length === 0">
            <div class="p-10 text-center bg-white rounded-xl border border-slate-200">
                <p class="text-sm font-bold text-slate-900">Tidak ada praktikum yang cocok dengan filter hari ini.</p>
                <p class="text-sm text-slate-600 mt-1">Pilih "Semua hari" untuk melihat semua jadwal.</p>
            </div>
        </template>

        <template x-for="g in praktikumGrup" :key="'p-' + g.hari">
            <div class="space-y-3">
                <div class="flex items-baseline justify-between gap-3 border-b border-slate-200 pb-2">
                    <h3 class="text-lg font-black text-slate-900" x-text="g.hari"></h3>
                    <span class="text-xs font-semibold text-slate-600" x-text="g.items.length + ' praktikum'"></span>
                </div>

                <template x-for="(item, idx) in g.items" :key="'p-' + g.hari + '-' + idx">
                    <article class="group relative overflow-hidden rounded-xl bg-white border border-slate-200 p-5 flex flex-col gap-4 transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC]">
                        <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>

                        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center gap-4">
                            <div class="sm:w-44 shrink-0 space-y-2">
                                <p class="text-sm font-black text-[#334EAC]" x-text="item.mulai + ' - ' + item.selesai"></p>
                                <span class="inline-flex px-2.5 py-1 rounded-md bg-[#072B63] text-white text-xs font-bold"
                                      x-text="item.ruang || 'Lab Komputer'"></span>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-base font-bold text-slate-900 leading-snug transition-colors group-hover:text-[#334EAC]" x-text="item.mata_kuliah"></h4>
                                    <span x-show="item.tanda"
                                          class="text-xs font-black px-2 py-0.5 rounded border border-[#334EAC] text-[#334EAC]"
                                          x-text="item.tanda"></span>
                                </div>
                                <p class="text-sm text-slate-600 mt-1" x-show="item.dosen" x-text="item.dosen"></p>
                            </div>

                            <span x-show="item.sks"
                                  class="self-start text-xs font-bold px-2.5 py-1 rounded-md border border-slate-300 text-slate-700"
                                  x-text="item.sks + ' SKS'"></span>
                        </div>

                        <div class="relative z-10 space-y-2">
                            <template x-for="grup in tanggalGrup(item)" :key="grup.nama">
                                <div x-show="grup.tanggal.length > 0" class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-slate-600 w-24" x-text="grup.nama"></span>
                                    <template x-for="t in grup.tanggal" :key="t.iso">
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-lg border"
                                              :class="t.lewat ? 'border-slate-200 bg-slate-50 text-slate-400' : (t.hariIni ? 'border-[#334EAC] bg-[#334EAC] text-white' : 'border-[#334EAC] bg-white text-[#334EAC]')"
                                              x-text="t.label + ' · ' + t.status"></span>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </article>
                </template>
            </div>
        </template>
    </div>
</section>

@once
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('jadwalKuliah', (data) => ({
            kelasList: data.kelas || [],
            hariList: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            kontakWa: 'https://wa.me/6289638943275',
            semester: '',
            kelas: '',
            mode: 'kuliah',
            hari: '',
            cari: '',
            tick: 0,
            tersalin: false,

            init() {
                const hariIni = this.todayName();
                const p = new URLSearchParams(window.location.search);
                let saved = {};
                try { saved = JSON.parse(localStorage.getItem('jadwal-pilihan') || '{}'); } catch (e) {}

                this.semester = p.get('semester') || saved.semester || (this.semesterOptions.includes('5') ? '5' : (this.semesterOptions[0] || ''));
                this.kelas = p.get('kelas') || saved.kelas || '';
                this.mode = p.get('mode') || saved.mode || 'kuliah';
                this.hari = p.has('hari') ? p.get('hari') : (this.hariList.includes(hariIni) ? hariIni : '');
                this.cari = p.get('cari') || '';
                this.normalize();

                if (window.location.hash === '#jadwal') this.tulisUrl(true);
                setInterval(() => this.tick++, 60000);
            },

            get semesterOptions() {
                return [...new Set(this.kelasList.map(k => String(k.semester)))].sort((a, b) => a - b);
            },

            get kelasOptions() {
                return this.kelasList
                    .filter(k => String(k.semester) === this.semester)
                    .map(k => k.kelas)
                    .sort((a, b) => a.localeCompare(b, 'id'));
            },

            get aktif() {
                return this.kelasList.find(k =>
                    String(k.semester) === this.semester && k.kelas === this.kelas
                ) || null;
            },

            get cariAktif() {
                return this.cari.trim() !== '';
            },

            get hasilCari() {
                if (!this.cariAktif) return [];
                const q = this.cari.trim().toLowerCase();
                const hasil = [];
                this.kelasList.forEach(k => {
                    (k[this.mode] || []).forEach(j => {
                        if (this.hari && j.hari !== this.hari) return;
                        const teks = (j.mata_kuliah + ' ' + (j.dosen || '')).toLowerCase();
                        if (teks.includes(q)) {
                            hasil.push({ ...j, semester: String(k.semester), kelas: k.kelas });
                        }
                    });
                });
                return hasil.sort((a, b) =>
                    Number(a.semester) - Number(b.semester) || a.kelas.localeCompare(b.kelas, 'id')
                );
            },

            saring(list) {
                return list.filter(j => !this.hari || j.hari === this.hari);
            },

            grupkan(list) {
                return this.hariList
                    .map(h => ({ hari: h, items: list.filter(j => j.hari === h) }))
                    .filter(g => g.items.length > 0);
            },

            get kuliahGrup() {
                return this.grupkan(this.saring(this.aktif?.kuliah || []));
            },

            get praktikumGrup() {
                return this.grupkan(this.saring(this.aktif?.praktikum || []));
            },

            hariIniIso() {
                this.tick;
                return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date());
            },

            tanggalGrup(item) {
                const hariIni = this.hariIniIso();
                const fmt = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' });
                const bentuk = (iso) => ({
                    iso,
                    label: fmt.format(new Date(iso + 'T00:00:00+07:00')),
                    lewat: iso < hariIni,
                    hariIni: iso === hariIni,
                    status: iso < hariIni ? 'Sudah lewat' : (iso === hariIni ? 'Hari ini' : 'Akan datang'),
                });
                const p = item.pertemuan || {};
                return [
                    { nama: 'Sebelum UTS', tanggal: (p.sebelum_uts || []).map(bentuk) },
                    { nama: 'Sesudah UTS', tanggal: (p.sesudah_uts || []).map(bentuk) },
                ];
            },

            normalize() {
                if (!this.semesterOptions.includes(this.semester)) {
                    this.semester = this.semesterOptions[0] || '';
                }
                if (!this.kelasOptions.includes(this.kelas)) {
                    this.kelas = this.kelasOptions.includes('RG') ? 'RG' : (this.kelasOptions[0] || '');
                }
            },

            setMode(m) {
                this.mode = m;
                this.simpan();
            },

            pilihHari(h) {
                this.hari = h;
                this.tulisUrl(true);
            },

            terima(d) {
                this.mode = d.mode || 'kuliah';
                this.semester = d.semester || this.semester;
                this.cari = d.cari || '';
                this.hari = '';
                this.normalize();
                this.simpan();
            },

            tabBerubah(v) {
                this.tulisUrl(v === 'jadwal');
            },

            tulisUrl(aktif) {
                const u = new URL(window.location.href);
                ['semester', 'kelas', 'mode', 'hari', 'cari'].forEach(k => u.searchParams.delete(k));
                if (aktif) {
                    u.hash = 'jadwal';
                    if (this.semester) u.searchParams.set('semester', this.semester);
                    if (this.kelas) u.searchParams.set('kelas', this.kelas);
                    if (this.mode !== 'kuliah') u.searchParams.set('mode', this.mode);
                    u.searchParams.set('hari', this.hari);
                    if (this.cariAktif) u.searchParams.set('cari', this.cari.trim());
                } else if (u.hash === '#jadwal') {
                    u.hash = '';
                }
                history.replaceState(null, '', u.toString());
            },

            salinLink() {
                this.tulisUrl(true);
                navigator.clipboard.writeText(window.location.href).then(() => {
                    this.tersalin = true;
                    setTimeout(() => this.tersalin = false, 2000);
                });
            },

            simpan() {
                try {
                    localStorage.setItem('jadwal-pilihan', JSON.stringify({
                        semester: this.semester,
                        kelas: this.kelas,
                        mode: this.mode,
                    }));
                } catch (e) {}
                this.tulisUrl(true);
            },

            todayName() {
                return new Intl.DateTimeFormat('id-ID', { weekday: 'long', timeZone: 'Asia/Jakarta' }).format(new Date());
            },

            menitSekarang() {
                const [h, m] = new Intl.DateTimeFormat('en-GB', {
                    hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Jakarta'
                }).format(new Date()).split(':').map(Number);
                return (h % 24) * 60 + m;
            },

            statusOf(j) {
                this.tick;
                if (j.hari !== this.todayName()) return '';
                const toMenit = t => { const [h, m] = t.split(':').map(Number); return h * 60 + m; };
                const now = this.menitSekarang();
                const mulai = toMenit(j.mulai);
                const selesai = toMenit(j.selesai);
                if (now >= mulai && now < selesai) return 'Sedang berlangsung';
                if (now < mulai) return 'Akan datang';
                return '';
            },
        }));
    });
</script>
@endonce