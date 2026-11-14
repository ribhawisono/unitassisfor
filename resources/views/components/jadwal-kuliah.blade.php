@php
    $jadwalPath = base_path('data/jadwal.json');
    $jadwalData = file_exists($jadwalPath) ? json_decode(file_get_contents($jadwalPath), true) : [];
    $jadwalData['kelas'] = $jadwalData['kelas'] ?? [];
@endphp

<section x-show="search === '' && activeTab === 'jadwal'" x-transition x-cloak id="jadwal" class="space-y-6">
    <div x-data="jadwalKuliah(@js($jadwalData))" class="space-y-6">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <label class="flex flex-col gap-1.5">
                <span class="text-xs font-bold text-slate-600">Angkatan</span>
                <select x-model="angkatan" @change="normalize(); simpan()"
                        class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-900 focus:outline-none focus:border-[#334EAC]">
                    <template x-for="a in angkatanOptions" :key="a">
                        <option :value="a" x-text="'Angkatan ' + a"></option>
                    </template>
                </select>
            </label>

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
                <span class="text-xs font-bold text-slate-600">Cari mata kuliah atau dosen</span>
                <input type="text" x-model="cari" placeholder="Contoh: Kewirausahaan"
                       class="w-full bg-white border border-slate-200 rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-900 focus:outline-none focus:border-[#334EAC]">
            </label>
        </div>

        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter hari">
            <button type="button" @click="hari = ''"
                    :class="hari === '' ? 'bg-[#334EAC] text-white border-[#334EAC]' : 'bg-white text-slate-700 border-slate-200 hover:border-[#334EAC]'"
                    class="px-4 py-2 rounded-lg border text-sm font-semibold transition-colors">
                Semua hari
            </button>
            <template x-for="h in hariList" :key="h">
                <button type="button" @click="hari = h"
                        :class="hari === h ? 'bg-[#334EAC] text-white border-[#334EAC]' : 'bg-white text-slate-700 border-slate-200 hover:border-[#334EAC]'"
                        class="px-4 py-2 rounded-lg border text-sm font-semibold transition-colors"
                        x-text="h"></button>
            </template>
        </div>

        <p class="text-sm font-semibold text-slate-600" x-show="aktif">
            <span x-text="'Angkatan ' + angkatan + ' · Semester ' + semester + ' · Kelas ' + kelas"></span>
        </p>

        <template x-if="!aktif">
            <div class="p-10 text-center bg-white rounded-xl border border-slate-200 space-y-3">
                <p class="text-sm font-bold text-slate-900">Jadwal untuk kombinasi ini belum tersedia.</p>
                <p class="text-sm text-slate-600">Pilih angkatan, semester, atau kelas lain, atau hubungi pengurus Unitas SI.</p>
                <a :href="kontakWa" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 text-sm font-semibold text-[#334EAC] hover:text-[#072B63] transition-colors">
                    Hubungi pengurus via WhatsApp <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </template>

        <template x-if="aktif && aktif.jadwal.length === 0">
            <div class="p-10 text-center bg-white rounded-xl border border-slate-200 space-y-3">
                <p class="text-sm font-bold text-slate-900">Jadwal kelas ini sedang disiapkan pengurus.</p>
                <p class="text-sm text-slate-600">Cek lagi nanti, atau tanyakan langsung ke pengurus Unitas SI.</p>
            </div>
        </template>

        <template x-if="aktif && aktif.jadwal.length > 0 && grup.length === 0">
            <div class="p-10 text-center bg-white rounded-xl border border-slate-200">
                <p class="text-sm font-bold text-slate-900">Tidak ada kuliah yang cocok dengan filter ini.</p>
                <p class="text-sm text-slate-600 mt-1">Coba ubah hari atau kata kunci pencarian.</p>
            </div>
        </template>

        <template x-for="g in grup" :key="g.hari">
            <div class="space-y-3">
                <div class="flex items-baseline justify-between gap-3 border-b border-slate-200 pb-2">
                    <h3 class="text-lg font-black text-slate-900" x-text="g.hari"></h3>
                    <span class="text-xs font-semibold text-slate-600" x-text="g.items.length + ' kelas'"></span>
                </div>

                <template x-for="(item, idx) in g.items" :key="g.hari + '-' + idx">
                    <article class="group relative overflow-hidden rounded-xl bg-white border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center gap-4 transition-all duration-300 ease-out hover:-translate-y-1 hover:shadow-xl hover:border-[#334EAC]">
                        <span class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20" aria-hidden="true"></span>

                        <div class="relative z-10 sm:w-40 shrink-0">
                            <p class="text-sm font-black text-[#334EAC]" x-text="item.mulai"></p>
                            <p class="text-sm font-semibold text-slate-600" x-text="item.selesai"></p>
                        </div>

                        <div class="relative z-10 flex-1 min-w-0">
                            <h4 class="font-bold text-slate-900 leading-snug transition-colors group-hover:text-[#334EAC]" x-text="item.mata_kuliah"></h4>
                            <p class="text-xs text-slate-600 mt-1" x-text="meta(item)"></p>
                        </div>

                        <span x-show="statusOf(item)"
                              class="relative z-10 text-xs font-semibold text-[#334EAC] sm:text-right"
                              x-text="statusOf(item)"></span>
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
            angkatan: '',
            semester: '',
            kelas: '',
            hari: '',
            cari: '',
            tick: 0,

            init() {
                const hariIni = this.todayName();
                this.hari = this.hariList.includes(hariIni) ? hariIni : '';

                const p = new URLSearchParams(window.location.search);
                let saved = {};
                try { saved = JSON.parse(localStorage.getItem('jadwal-pilihan') || '{}'); } catch (e) {}

                this.angkatan = p.get('angkatan') || saved.angkatan || this.angkatanOptions[0] || '';
                this.semester = p.get('semester') || saved.semester || '';
                this.kelas = p.get('kelas') || saved.kelas || '';
                this.normalize();

                setInterval(() => this.tick++, 60000);
            },

            get angkatanOptions() {
                return [...new Set(this.kelasList.map(k => String(k.angkatan)))].sort((a, b) => b - a);
            },

            get semesterOptions() {
                return [...new Set(
                    this.kelasList
                        .filter(k => String(k.angkatan) === this.angkatan)
                        .map(k => String(k.semester))
                )].sort((a, b) => a - b);
            },

get kelasOptions() {
    return this.kelasList
        .filter(k => String(k.angkatan) === this.angkatan && String(k.semester) === this.semester)
        .map(k => k.kelas)
        .sort((a, b) => a.localeCompare(b, 'id'));
},

            get aktif() {
                return this.kelasList.find(k =>
                    String(k.angkatan) === this.angkatan &&
                    String(k.semester) === this.semester &&
                    k.kelas === this.kelas
                ) || null;
            },

            get daftar() {
                if (!this.aktif) return [];
                const q = this.cari.trim().toLowerCase();
                return this.aktif.jadwal.filter(j => {
                    const cocokHari = !this.hari || j.hari === this.hari;
                    const cocokCari = !q || (j.mata_kuliah + ' ' + (j.dosen || '')).toLowerCase().includes(q);
                    return cocokHari && cocokCari;
                });
            },

            get grup() {
                return this.hariList
                    .map(h => ({ hari: h, items: this.daftar.filter(j => j.hari === h) }))
                    .filter(g => g.items.length > 0);
            },

            meta(j) {
                const bagian = [];
                if (j.dosen) bagian.push(j.dosen);
                if (j.ruang) bagian.push(j.ruang);
                if (j.sks) bagian.push(j.sks + ' SKS');
                return bagian.join(' • ') || '-';
            },

            normalize() {
                if (!this.semesterOptions.includes(this.semester)) {
                    this.semester = this.semesterOptions[0] || '';
                }
                if (!this.kelasOptions.includes(this.kelas)) {
                    this.kelas = this.kelasOptions[0] || '';
                }
            },

            simpan() {
                try {
                    localStorage.setItem('jadwal-pilihan', JSON.stringify({
                        angkatan: this.angkatan,
                        semester: this.semester,
                        kelas: this.kelas,
                    }));
                } catch (e) {}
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