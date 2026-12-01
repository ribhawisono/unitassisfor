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
<x-site-layout inline-scroll-to-top body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
    <x-slot:head>
    <meta name="description" content="Pusat Informasi Akademis, KRS, Biaya Kuliah, Ujian, dan Ensiklopedi Sistem Informasi Unindra">

    <title>Pusat Informasi Akademis - Unitas Sistem Informasi</title>



    <style>

        [x-cloak] { display: none !important; }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    </x-slot:head>


    <x-navbar :mobile-sticky="false" />

    <main class="flex-1 py-16 px-6 max-w-7xl mx-auto w-full space-y-10"
          @hashchange.window="readTab()" @popstate.window="readTab()"
          x-data="{
              activeTab: 'kurikulum',
              search: '',
              activeModal: null,
              copied: false,
              copyError: '',
              allInfo: {{ Illuminate\Support\Js::from($informasi->map(function ($item) { $row = $item->toArray(); $row['image_url'] = $item->image_path ? \App\Services\SeoMetadata::image($item->image_path) : null; $row['content'] = \App\Support\ArticleHtml::sanitize($row['content'] ?? ''); return $row; })->values()) }},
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
          <div x-data="reactiveCatalog({ pageName: 'module_page', section: 'kurikulum' })" class="space-y-5">
            <form x-ref="filters" @submit.prevent="submit(false)" method="GET" action="{{ route(request()->routeIs('modules.index') ? 'modules.index' : 'academic.index') }}#kurikulum" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
              @foreach(request()->except(['module_q','module_semester','module_page']) as $key=>$value) @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
              <label class="grid w-full min-w-0 gap-1 text-sm font-semibold">Cari mata kuliah<input name="module_q" type="search" value="{{ $moduleSearch }}" @input.debounce.300ms="submit(true)" class="w-full min-w-0 rounded-lg border p-3"></label>
              <label class="grid w-full min-w-0 gap-1 text-sm font-semibold">Semester<select name="module_semester" @change="submit(false)" class="w-full min-w-0 rounded-lg border p-3"><option value="">Semua semester</option>@foreach($curriculum as $sem)<option value="{{ $sem['semester'] }}" @selected((string)$sem['semester']===$moduleSemester)>Semester {{ $sem['semester'] }}</option>@endforeach</select></label>
              <button class="w-full min-w-0 rounded-lg bg-[#334EAC] px-5 py-3 font-semibold text-white">Cari</button>
            </form>
            <x-reactive-results :total="$modules->total()" layout="modules">@include('partials.modules-results')</x-reactive-results>
          </div>
        </section>
        <x-jadwal-kuliah />
        @php
            $krsData = $informasi->where('category', 'Panduan KRS & Praktikum');
        @endphp
        <section x-show="search === '' && activeTab === 'krs'" x-transition x-cloak class="space-y-6" id="krs" role="tabpanel" aria-labelledby="tab-krs">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @if ($krsData->count() > 0)
                    @foreach ($krsData as $info)
                        <div class="relative overflow-hidden p-6 rounded-3xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-xl hover:shadow-[#334EAC]/10 hover:border-[#334EAC] group flex flex-col justify-between cursor-pointer"
                             @click="activeModal = allInfo.find(item => item.id === {{ (int) $info->id }})">

                            <div class="absolute top-0 left-0 w-full h-1 bg-[#334EAC] transition-all duration-300 origin-center scale-x-75 group-hover:scale-x-100"></div>

                            <div class="space-y-3 pt-1">
                                <x-card-thumbnail :src="$info->image_path ? \App\Services\SeoMetadata::image($info->image_path) : null" class="rounded-xl" />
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

            @if ($academicTimelines->isNotEmpty())
                <section class="space-y-4" aria-labelledby="kalender-akademik-heading">
                    <h2 id="kalender-akademik-heading" class="text-xl font-black text-slate-900">Kalender Akademik</h2>
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($academicTimelines as $item)
                            <article class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div>
                                    <h3 class="font-bold text-slate-900">{{ $item->title }}</h3>
                                    <p class="mt-1 text-sm font-semibold text-[#334EAC]">{{ $item->starts_on }} — {{ $item->ends_on }}</p>
                                </div>
                                @if ($item->description)
                                    <p class="text-sm leading-relaxed text-slate-600">{{ $item->description }}</p>
                                @endif
                                @if ($item->source_url)
                                    <a class="inline-flex items-center gap-2 text-sm font-semibold text-[#334EAC] underline underline-offset-4" href="{{ $item->source_url }}" target="_blank" rel="noopener noreferrer">
                                        Sumber resmi
                                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4h6v6m-11 4L20 4M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6"/></svg>
                                    </a>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($academicGroups->isNotEmpty())
                <section class="space-y-4" aria-labelledby="grup-mahasiswa-heading">
                    <h2 id="grup-mahasiswa-heading" class="text-xl font-black text-slate-900">Grup Mahasiswa</h2>
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($academicGroups as $group)
                            <a href="{{ $group->url }}" target="_blank" rel="noopener noreferrer" class="flex min-w-0 items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 font-semibold text-[#334EAC] shadow-sm transition hover:border-[#334EAC] hover:shadow-md">
                                <span class="break-words">{{ $group->title }}</span>
                                <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4h6v6m-11 4L20 4M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6"/></svg>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </section>

        @php
            $biayaData = $informasi->where('category', 'Biaya & Syarat Ujian');
        @endphp
        <section x-show="search === '' && activeTab === 'biaya'" x-transition x-cloak class="space-y-6" id="biaya" role="tabpanel" aria-labelledby="tab-biaya">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @if ($biayaData->count() > 0)
                    @foreach ($biayaData as $info)
                        <div class="relative overflow-hidden p-6 rounded-3xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-xl hover:shadow-amber-500/10 hover:border-amber-500 group flex flex-col justify-between cursor-pointer"
                             @click="activeModal = allInfo.find(item => item.id === {{ (int) $info->id }})">

                            <div class="absolute top-0 left-0 w-full h-1 bg-amber-500 transition-all duration-300 origin-center scale-x-75 group-hover:scale-x-100"></div>

                            <div class="space-y-3 pt-1">
                                <x-card-thumbnail :src="$info->image_path ? \App\Services\SeoMetadata::image($info->image_path) : null" class="rounded-xl" />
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
                             @click="activeModal = allInfo.find(item => item.id === {{ (int) $info->id }})">

                            <div class="absolute top-0 left-0 w-full h-1 bg-[#334EAC] transition-all duration-300 origin-center scale-x-75 group-hover:scale-x-100"></div>

                            <div class="space-y-3 pt-1">
                                <x-card-thumbnail :src="$info->image_path ? \App\Services\SeoMetadata::image($info->image_path) : null" class="rounded-xl" />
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
                    <div class="rich-content text-slate-700 border-t border-slate-100 pt-4"
                         x-html="activeModal?.content"></div>
                </template>

                <template x-if="activeModal?.image_url">
                    <div class="space-y-2 pt-2">
                        <p class="text-xs font-bold text-slate-500">Lampiran Infografis / Dokumen:</p>
                        <a :href="activeModal?.image_url" target="_blank" class="block rounded-2xl overflow-hidden border border-slate-200 hover:opacity-90 transition-opacity">
                            <img loading="lazy" decoding="async" :src="activeModal?.image_url" alt="Lampiran" class="w-full h-auto object-cover max-h-80">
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
