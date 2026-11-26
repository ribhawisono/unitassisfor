@php
    $jadwalAll = file_exists(base_path('data/jadwal.json'))
        ? json_decode(file_get_contents(base_path('data/jadwal.json')), true)
        : ['kelas' => []];

    $indexStatis = [];
    $n = 0;
    foreach ($curriculum as $sem) {
        foreach ($sem['courses'] as $c) {
            $indexStatis[] = [
                'id' => 'kur-' . $n++,
                'title' => $c['name'],
                'excerpt' => 'Kurikulum Semester ' . $sem['semester'] . ' · Kode ' . $c['code'],
                'content' => '',
                'category' => 'Kurikulum',
                'tab' => 'kurikulum',
            ];
        }
    }

    $jadwalGrup = [];
    foreach ($jadwalAll['kelas'] ?? [] as $k) {
        foreach (['kuliah', 'praktikum'] as $mode) {
            foreach ($k[$mode] ?? [] as $j) {
                $key = $mode . '|' . $k['semester'] . '|' . $j['mata_kuliah'];
                if (!isset($jadwalGrup[$key])) {
                    $jadwalGrup[$key] = [
                        'id' => 'jdw-' . $n++,
                        'title' => $j['mata_kuliah'],
                        'excerpt' => ($mode === 'kuliah' ? 'Jadwal kuliah' : 'Jadwal praktikum lab') . ' Semester ' . $k['semester'],
                        'content' => trim(($j['dosen'] ?? '') . ' ' . ($j['ruang'] ?? '')),
                        'category' => 'Jadwal',
                        'tab' => 'jadwal',
                        'mode' => $mode,
                        'semester' => (string) $k['semester'],
                    ];
                }
            }
        }
    }
    $indexStatis = array_merge($indexStatis, array_values($jadwalGrup));
@endphp
<x-site-layout body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <meta name="description" content="Pusat Informasi Akademis, KRS, Biaya Kuliah, Ujian, dan Ensiklopedi Sistem Informasi Unindra">

    <title>Pusat Informasi Akademis - Unitas Sistem Informasi</title>



    <style>

        [x-cloak] { display: none !important; }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    </x-slot:head>


    <x-navbar />

    <main class="flex-1 py-16 px-6 max-w-7xl mx-auto w-full space-y-10"
          @hashchange.window="readTab()" @popstate.window="readTab()"
          x-data="{
              activeTab: 'kurikulum',
              search: '',
              activeModal: null,
              copied: false,
              copyError: '',
              allInfo: {{ Illuminate\Support\Js::from($informasi->values()) }},
              indexStatis: {{ Illuminate\Support\Js::from($indexStatis) }},
              init() {
                  this.readTab();
                  this.$watch('activeTab', v => {
                      if (window.location.hash !== '#' + v) history.pushState(null, '', '#' + v);
                      window.dispatchEvent(new CustomEvent('tab-berubah', { detail: v }));
                  });
                  const urlParams = new URLSearchParams(window.location.search);
                  const openId = urlParams.get('open');
                  if (openId) {
                      const target = this.allInfo.find(i => i.id == openId);
                      if (target) {
                          this.activeModal = target;
                          if (target.category === 'Panduan KRS & Praktikum') this.activeTab = 'krs';
                          else if (target.category === 'Biaya & Syarat Ujian') this.activeTab = 'biaya';
                          else if (target.category === 'Ensiklopedi Sisfor') this.activeTab = 'ensiklopedi';
                      }
                  }
              },
              readTab() {
                  const tab = location.hash.slice(1);
                  this.activeTab = ['kurikulum', 'jadwal', 'krs', 'biaya', 'ensiklopedi'].includes(tab) ? tab : 'kurikulum';
              },
              async copyLink(id) {
                  if (!id) return;
                  this.copyError = '';
                  this.copied = false;
                  const link = `${window.location.origin}${window.location.pathname}?open=${id}`;
                  try {
                      await navigator.clipboard.writeText(link);
                      this.copied = true;
                      setTimeout(() => this.copied = false, 2000);
                  } catch {
                      this.copyError = 'Tautan gagal disalin. Salin alamat berikut secara manual: ' + link;
                  }
              },
              get searchResults() {
                  if (this.search === '') return [];
                  const q = this.search.toLowerCase();
                  return [...this.indexStatis, ...this.allInfo].filter(i =>
                      `${i.title || ''} ${i.excerpt || ''} ${i.content || ''}`.toLowerCase().includes(q)
                  );
              },
              pilih(item) {
                  if (item.tab === 'kurikulum') {
                      this.activeTab = 'kurikulum';
                      this.search = '';
                  } else if (item.tab === 'jadwal') {
                      this.activeTab = 'jadwal';
                      this.search = '';
                      window.dispatchEvent(new CustomEvent('jadwal-cari', {
                          detail: { mode: item.mode, semester: item.semester, cari: item.title }
                      }));
                  } else {
                      this.activeModal = item;
                  }
              }
          }">

        <section class="text-center space-y-3">
            <h1 class="text-3xl md:text-5xl font-black text-slate-900 tracking-tight">
                Pusat Informasi Akademis
            </h1>
            <p class="text-slate-500 text-sm md:text-base max-w-2xl mx-auto font-medium">
                Cari jadwal kuliah, materi per semester, panduan KRS, dan informasi ujian.
            </p>
        </section>

        <div class="max-w-2xl mx-auto relative z-10">
            <input type="text" x-model="search" placeholder="Cari mata kuliah, jadwal, syarat ujian, atau istilah kampus..."
                   class="w-full bg-white border border-slate-200 rounded-full px-6 py-4 text-sm font-bold text-slate-800 focus:outline-none focus:border-[#334EAC] focus:ring-4 focus:ring-[#334EAC]/10 transition-all shadow-sm pl-14">
            <svg class="w-5 h-5 absolute left-5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
        </div>

        <div class="p-1.5 bg-slate-200/60 rounded-3xl md:rounded-full max-w-4xl mx-auto w-full">
            <div role="tablist" aria-label="Informasi akademis" class="flex gap-1.5 overflow-x-auto snap-x snap-mandatory scrollbar-hide md:grid md:grid-cols-5 md:overflow-visible w-full">
                <button role="tab" id="tab-kurikulum" aria-controls="kurikulum" :aria-selected="activeTab === 'kurikulum'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'kurikulum'; search = ''"
                        :class="activeTab === 'kurikulum' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 md:px-0 md:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Kurikulum & Materi
                </button>
                <button role="tab" id="tab-jadwal" aria-controls="jadwal" :aria-selected="activeTab === 'jadwal'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'jadwal'; search = ''"
                        :class="activeTab === 'jadwal' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 md:px-0 md:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Jadwal Kuliah
                </button>
                <button role="tab" id="tab-krs" aria-controls="krs" :aria-selected="activeTab === 'krs'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'krs'; search = ''"
                        :class="activeTab === 'krs' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 md:px-0 md:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Panduan KRS
                </button>
                <button role="tab" id="tab-biaya" aria-controls="biaya" :aria-selected="activeTab === 'biaya'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'biaya'; search = ''"
                        :class="activeTab === 'biaya' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 md:px-0 md:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Biaya & Ujian
                </button>
                <button role="tab" id="tab-ensiklopedi" aria-controls="ensiklopedi" :aria-selected="activeTab === 'ensiklopedi'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'ensiklopedi'; search = ''"
                        :class="activeTab === 'ensiklopedi' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 md:px-0 md:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Ensiklopedi Sisfor
                </button>
            </div>
        </div>

        <section x-show="search !== ''" x-transition x-cloak class="space-y-6">
            <p class="text-xs font-bold text-slate-500 px-1">
                Menampilkan <span x-text="searchResults.length"></span> hasil untuk "<span x-text="search"></span>" di semua kategori
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <template x-for="info in searchResults" :key="info.id">
                    <div class="relative overflow-hidden p-6 rounded-3xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-xl hover:shadow-slate-500/10 hover:border-slate-400 group flex flex-col justify-between cursor-pointer"
                         @click="pilih(info)">
                        <div class="absolute top-0 left-0 w-full h-1 bg-slate-400 transition-all duration-300 origin-center scale-x-75 group-hover:scale-x-100"></div>

                        <div class="space-y-3 pt-1">
                            <p class="text-xs font-bold text-[#334EAC]" x-text="info.category || 'Info'"></p>
                            <h3 class="font-black text-slate-900 text-base leading-snug group-hover:text-slate-700 transition-colors line-clamp-2" x-text="info.title"></h3>
                            <p class="text-xs text-slate-500 leading-relaxed line-clamp-3" x-text="info.excerpt"></p>
                        </div>

                        <div class="pt-4 mt-5 border-t border-slate-100 flex items-center justify-between text-xs font-black text-slate-700">
                            <span x-text="info.tab ? 'Buka' : 'Lihat Detail'"></span>
                            <span class="transition-transform duration-300 group-hover:translate-x-1.5">&rarr;</span>
                        </div>
                    </div>
                </template>

                <div x-show="searchResults.length === 0" class="col-span-full p-12 text-center bg-white rounded-3xl border border-slate-200 space-y-2">
                    <p class="text-sm text-slate-500 font-bold">Tidak ada informasi yang cocok dengan pencarianmu.</p>
                    <p class="text-xs text-slate-400">Coba kata kunci lain, misalnya nama mata kuliah atau istilah kampus.</p>
                </div>
            </div>
        </section>

        <section x-show="search === '' && activeTab === 'kurikulum'" x-transition x-cloak class="space-y-8" id="kurikulum" role="tabpanel" aria-labelledby="tab-kurikulum">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
                @foreach ($curriculum as $sem)
                    @php
                        $totalSksSemester = collect($sem['courses'])->sum('total_sks');
                    @endphp

                    <div class="relative overflow-hidden rounded-3xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-[#334EAC]/10 hover:border-[#334EAC] group flex flex-col">
                        <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20"></div>

                        <div class="px-7 py-5 flex items-center justify-between border-b bg-slate-50 border-slate-100 relative z-10">
                            <h3 class="text-lg font-black tracking-tight uppercase text-slate-900 group-hover:text-[#334EAC] transition-colors">
                                Semester {{ $sem['semester'] }}
                            </h3>
                            <span class="text-xs font-extrabold px-3.5 py-1.5 rounded-full bg-[#334EAC]/10 text-[#334EAC] border border-[#334EAC]/10">
                                {{ $totalSksSemester }} Total SKS
                            </span>
                        </div>

                        <div class="p-5 overflow-x-auto relative z-10">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="text-[11px] font-black uppercase text-slate-400 border-b border-slate-100">
                                        <th class="py-2 px-3">Kode</th>
                                        <th class="py-2 px-3">Mata Kuliah</th>
                                        <th class="py-2 px-3 text-center">Komponen SKS</th>
                                        <th class="py-2 px-3 text-center">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs">
                                    @foreach ($sem['courses'] as $course)
                                        <tr class="hover:bg-[#334EAC]/70 transition-colors">
                                            <td class="py-3 px-3 font-mono font-bold text-slate-400">{{ $course['code'] }}</td>
                                            <td class="py-3 px-3 font-bold text-slate-800">{{ $course['name'] }}</td>
                                            <td class="py-3 px-3 text-center">
                                                <div class="flex flex-wrap items-center justify-center gap-1">
                                                    @if ($course['teori'] > 0)
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#334EAC]/10 text-[#334EAC] border border-[#334EAC]/10">{{ $course['teori'] }} SKS Teori</span>
                                                    @endif
                                                    @if ($course['praktikum'] > 0)
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">{{ $course['praktikum'] }} SKS Praktikum</span>
                                                    @endif
                                                    @if ($course['praktek'] > 0)
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-100">{{ $course['praktek'] }} SKS Praktek</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="py-3 px-3 text-center">
                                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg font-black text-xs bg-slate-100 text-slate-700">
                                                    {{ $course['total_sks'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between text-xs relative z-10 mt-auto">
                            <span class="text-slate-500 font-medium">Materi Perkuliahan Semester {{ $sem['semester'] }}</span>
                            @if (!empty($sem['module_path']) && Storage::disk('public')->exists($sem['module_path']))
                                <a href="{{ asset('storage/' . $sem['module_path']) }}" download
                                   class="inline-flex items-center gap-1.5 font-bold text-white bg-[#334EAC] hover:bg-[#334EAC] px-3.5 py-1.5 rounded-full transition-all shadow-sm">
                                    &darr; Download Modul
                                </a>
                            @else
                                <span class="font-bold text-[#334EAC] cursor-not-allowed opacity-60">
                                    Modul Belum Tersedia
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <x-jadwal-kuliah />
        <section class="space-y-4"><h2 class="text-xl font-bold">Kalender Akademik</h2>@forelse($academicTimelines as $item)<article class="rounded-xl border p-4"><h3 class="font-semibold">{{ $item->title }}</h3><p>{{ $item->starts_on }} — {{ $item->ends_on }}</p><p>{{ $item->description }}</p>@if($item->source_url)<a class="text-[#334EAC] underline" href="{{ $item->source_url }}" rel="noopener">Sumber resmi</a>@endif</article>@empty<p class="text-slate-600">Kalender akademik belum diumumkan.</p>@endforelse</section>
        <section class="space-y-3"><h2 class="text-xl font-bold">Grup Mahasiswa</h2>@forelse($academicGroups as $group)<a href="{{ $group->url }}" rel="noopener" class="block break-words rounded-xl border p-4 text-[#334EAC]">{{ $group->title }}</a>@empty<p class="text-slate-600">Tautan grup resmi belum tersedia.</p>@endforelse</section>

        @php
            $krsData = $informasi->where('category', 'Panduan KRS & Praktikum');
        @endphp
        <section x-show="search === '' && activeTab === 'krs'" x-transition x-cloak class="space-y-6" id="krs" role="tabpanel" aria-labelledby="tab-krs">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @if ($krsData->count() > 0)
                    @foreach ($krsData as $info)
                        <div class="relative overflow-hidden p-6 rounded-3xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-xl hover:shadow-[#334EAC]/10 hover:border-[#334EAC] group flex flex-col justify-between cursor-pointer"
                             @click="activeModal = {{ Illuminate\Support\Js::from($info) }}">

                            <div class="absolute top-0 left-0 w-full h-1 bg-[#334EAC] transition-all duration-300 origin-center scale-x-75 group-hover:scale-x-100"></div>

                            <div class="space-y-3 pt-1">
                                <h3 class="font-black text-slate-900 text-base leading-snug group-hover:text-[#334EAC] transition-colors line-clamp-2">
                                    {{ $info->title }}
                                </h3>
                                <p class="text-xs text-slate-500 leading-relaxed line-clamp-3">
                                    {{ $info->excerpt }}
                                </p>
                            </div>

                            <div class="pt-4 mt-5 border-t border-slate-100 flex items-center justify-between text-xs font-black text-[#334EAC]">
                                <span>Lihat Detail Panduan</span>
                                <span class="transition-transform duration-300 group-hover:translate-x-1.5">&rarr;</span>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="col-span-full p-12 text-center bg-white rounded-3xl border border-slate-200 space-y-2">
                        <p class="text-sm text-slate-500 font-bold">Belum ada informasi Panduan KRS</p>
                        <p class="text-xs text-slate-400">Tambahkan data melalui Admin Panel &rarr; Kelola Informasi.</p>
                    </div>
                @endif
            </div>
        </section>

        @php
            $biayaData = $informasi->where('category', 'Biaya & Syarat Ujian');
        @endphp
        <section x-show="search === '' && activeTab === 'biaya'" x-transition x-cloak class="space-y-6" id="biaya" role="tabpanel" aria-labelledby="tab-biaya">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @if ($biayaData->count() > 0)
                    @foreach ($biayaData as $info)
                        <div class="relative overflow-hidden p-6 rounded-3xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-xl hover:shadow-amber-500/10 hover:border-amber-500 group flex flex-col justify-between cursor-pointer"
                             @click="activeModal = {{ Illuminate\Support\Js::from($info) }}">

                            <div class="absolute top-0 left-0 w-full h-1 bg-amber-500 transition-all duration-300 origin-center scale-x-75 group-hover:scale-x-100"></div>

                            <div class="space-y-3 pt-1">
                                <h3 class="font-black text-slate-900 text-base leading-snug group-hover:text-amber-600 transition-colors line-clamp-2">
                                    {{ $info->title }}
                                </h3>
                                <p class="text-xs text-slate-500 leading-relaxed line-clamp-3">
                                    {{ $info->excerpt }}
                                </p>
                            </div>

                            <div class="pt-4 mt-5 border-t border-slate-100 flex items-center justify-between text-xs font-black text-amber-600">
                                <span>Baca Ketentuan Ujian</span>
                                <span class="transition-transform duration-300 group-hover:translate-x-1.5">&rarr;</span>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="col-span-full p-12 text-center bg-white rounded-3xl border border-slate-200 space-y-2">
                        <p class="text-sm text-slate-500 font-bold">Belum ada informasi Biaya & Syarat Ujian.</p>
                        <p class="text-xs text-slate-400">Tambahkan data melalui Admin Panel &rarr; Kelola Informasi.</p>
                    </div>
                @endif
            </div>
        </section>

        @php
            $ensiklopediData = $informasi->where('category', 'Ensiklopedi Sisfor');
        @endphp
        <section x-show="search === '' && activeTab === 'ensiklopedi'" x-transition x-cloak class="space-y-6" id="ensiklopedi" role="tabpanel" aria-labelledby="tab-ensiklopedi">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @if ($ensiklopediData->count() > 0)
                    @foreach ($ensiklopediData as $info)
                        <div class="relative overflow-hidden p-6 rounded-3xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-xl hover:shadow-[#334EAC]/10 hover:border-[#334EAC] group flex flex-col justify-between cursor-pointer"
                             @click="activeModal = {{ Illuminate\Support\Js::from($info) }}">

                            <div class="absolute top-0 left-0 w-full h-1 bg-[#334EAC] transition-all duration-300 origin-center scale-x-75 group-hover:scale-x-100"></div>

                            <div class="space-y-3 pt-1">
                                <h3 class="font-black text-slate-900 text-base leading-snug group-hover:text-[#334EAC] transition-colors line-clamp-2">
                                    {{ $info->title }}
                                </h3>
                                <p class="text-xs text-slate-500 leading-relaxed line-clamp-3">
                                    {{ $info->excerpt }}
                                </p>
                            </div>

                            <div class="pt-4 mt-5 border-t border-slate-100 flex items-center justify-between text-xs font-black text-[#334EAC]">
                                <span>Penjelasan Istilah</span>
                                <span class="transition-transform duration-300 group-hover:translate-x-1.5">&rarr;</span>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="col-span-full p-12 text-center bg-white rounded-3xl border border-slate-200 space-y-2">
                        <p class="text-sm text-slate-500 font-bold">Belum ada Ensiklopedi Sisfor.</p>
                        <p class="text-xs text-slate-400">Tambahkan data melalui Admin Panel &rarr; Kelola Informasi.</p>
                    </div>
                @endif
            </div>
        </section>

        <div x-show="activeModal !== null"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">

            <div @click.away="activeModal = null"
                 class="bg-white rounded-3xl border border-slate-200 max-w-2xl w-full max-h-[85vh] overflow-y-auto p-6 md:p-8 space-y-6 shadow-2xl relative">

                <button @click="activeModal = null" class="absolute top-6 right-6 text-slate-400 hover:text-slate-800 font-bold text-lg p-2 rounded-full hover:bg-slate-100 transition-colors cursor-pointer">
                    &times;
                </button>

                <div class="space-y-2 pr-8">
                    <h2 class="text-xl md:text-2xl font-black text-slate-900 leading-snug" x-text="activeModal?.title"></h2>
                </div>

                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 text-xs font-semibold text-slate-600 leading-relaxed"
                     x-text="activeModal?.excerpt"></div>

                <template x-if="activeModal?.content">
                    <div class="text-xs md:text-sm text-slate-700 leading-relaxed whitespace-pre-line space-y-3 font-normal border-t border-slate-100 pt-4"
                         x-text="activeModal?.content"></div>
                </template>

                <template x-if="activeModal?.image_path">
                    <div class="space-y-2 pt-2">
                        <p class="text-xs font-bold text-slate-500">Lampiran Infografis / Dokumen:</p>
                        <a :href="'/storage/' + activeModal?.image_path" target="_blank" class="block rounded-2xl overflow-hidden border border-slate-200 hover:opacity-90 transition-opacity">
                            <img loading="lazy" decoding="async" :src="'/storage/' + activeModal?.image_path" alt="Lampiran" class="w-full h-auto object-cover max-h-80">
                        </a>
                    </div>
                </template>

                <p x-show="copyError" x-text="copyError" role="alert" class="break-all text-sm text-rose-700"></p>
                <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <button @click="copyLink(activeModal?.id)"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-[#334EAC]/10 hover:bg-[#334EAC]/10 text-[#334EAC] font-bold text-xs rounded-full transition-all cursor-pointer border border-[#334EAC]/10">
<svg x-show="copied" x-cloak aria-hidden="true" class="inline-block h-6 w-6 shrink-0 align-middle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg><svg x-show="!copied" aria-hidden="true" class="inline-block h-6 w-6 shrink-0 align-middle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg>
                        <span x-text="copied ? 'Tautan tersalin' : 'Salin tautan informasi'"></span>
                    </button>

                    <button @click="activeModal = null" class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-full transition-all cursor-pointer">
                        Tutup Informasi
                    </button>
                </div>
            </div>
        </div>

    </main>

    <x-footer />
</x-site-layout>
