<x-site-layout :seo="$examSeo" inline-scroll-to-top body-class="w-full min-h-screen bg-white text-slate-800 antialiased flex flex-col selection:bg-[#334EAC] selection:text-white">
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

    {{-- Both schedule panels read the empty search value in their visibility conditions. --}}
    <main class="flex-1 py-16 px-6 max-w-7xl mx-auto w-full space-y-10"
          @hashchange.window="readTab()" @popstate.window="readTab()"
          x-data="{
              activeTab: 'kurikulum',
              search: '',
              activeModal: null,
              copied: false,
              copyTimer: null,
              copyError: '',
              allInfo: {{ Illuminate\Support\Js::from($informasi->map(function ($item) { $row = $item->toArray(); $row['image_url'] = $item->image_path ? \App\Services\SeoMetadata::image($item->image_path) : null; $row['content'] = \App\Support\ArticleHtml::sanitize($row['content'] ?? ''); return $row; })->values()) }},
              init() {
                  this.readTab();
                  if (this.activeTab === 'jadwal') {
                      this.$nextTick(() => document.getElementById('jadwal')?.scrollIntoView());
                  }
                  this.$watch('activeTab', v => {
                      const url = new URL(location.href);
                      if (v !== 'jadwal-ujian') {
                          for (const key of ['tab', 'jenis', 'kelas', 'semester', 'q']) url.searchParams.delete(key);
                      }
                      if (url.hash !== '#' + v) {
                          url.hash = v;
                          history.pushState(null, '', url);
                      }
                      window.dispatchEvent(new CustomEvent('tab-berubah', { detail: v }));
                  });
                  const urlParams = new URLSearchParams(window.location.search);
                  const openId = urlParams.get('open');
                  if (openId) {
                      const target = this.allInfo.find(i => i.id == openId);
                      if (target) {
                          this.activeModal = target;
                          if (target.category === 'Panduan KRS & Praktikum') this.activeTab = 'ensiklopedi';
                          else if (target.category === 'Biaya & Syarat Ujian') this.activeTab = 'biaya';
                          else if (target.category === 'Ensiklopedi Sisfor') this.activeTab = 'ensiklopedi';
                      }
                  }
              },
              readTab() {
                  const hash = location.hash.slice(1);
                  const tab = hash === 'krs' ? 'ensiklopedi' : hash || new URLSearchParams(location.search).get('tab');
                  this.activeTab = ['kurikulum', 'jadwal', 'jadwal-ujian', 'kalender-akademik', 'biaya', 'ensiklopedi'].includes(tab) ? tab : 'kurikulum';
              },
              async copyLink(id) {
                  if (!id) return;
                  clearTimeout(this.copyTimer);
                  this.copyError = '';
                  this.copied = false;
                  const link = `${window.location.origin}${window.location.pathname}?open=${id}`;
                  try {
                      await this.$writeClipboard(link);
                      this.copied = true;
                      this.copyTimer = setTimeout(() => this.copied = false, 3500);
                  } catch {
                      this.copyError = 'Tautan gagal disalin. Salin alamat berikut secara manual: ' + link;
                  }
              }
          }">

        <section class="text-center space-y-3">
            <h1 class="text-3xl md:text-5xl font-black text-slate-900 tracking-tight">
                Pusat Informasi Akademis
            </h1>
            <p class="text-slate-500 text-sm md:text-base max-w-2xl mx-auto font-medium">
                Cari jadwal kuliah, jadwal ujian (UTS/UAS/UPM), materi per semester, dan informasi akademik.
            </p>
        </section>

        <div class="p-1.5 bg-slate-200/60 rounded-3xl md:rounded-full max-w-6xl mx-auto w-full">
            <div role="tablist" aria-label="Informasi akademis" class="flex gap-1.5 overflow-x-auto snap-x snap-mandatory scrollbar-hide lg:grid lg:grid-cols-6 lg:overflow-visible w-full">
                <button role="tab" id="tab-kurikulum" aria-controls="kurikulum" :aria-selected="activeTab === 'kurikulum'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'kurikulum'"
                        :class="activeTab === 'kurikulum' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 lg:px-0 lg:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Kurikulum & Materi
                </button>
                <button role="tab" id="tab-jadwal" aria-controls="jadwal" :aria-selected="activeTab === 'jadwal'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'jadwal'"
                        :class="activeTab === 'jadwal' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 lg:px-0 lg:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Jadwal Kuliah
                </button>
                <button role="tab" id="tab-jadwal-ujian" aria-controls="jadwal-ujian" :aria-selected="activeTab === 'jadwal-ujian'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'jadwal-ujian'"
                        :class="activeTab === 'jadwal-ujian' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 lg:px-0 lg:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Jadwal Ujian
                </button>
                <button role="tab" id="tab-kalender-akademik" aria-controls="kalender-akademik" :aria-selected="activeTab === 'kalender-akademik'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'kalender-akademik'"
                        :class="activeTab === 'kalender-akademik' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 lg:px-0 lg:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Kalender Akademik
                </button>
                <button role="tab" id="tab-biaya" aria-controls="biaya" :aria-selected="activeTab === 'biaya'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'biaya'"
                        :class="activeTab === 'biaya' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 lg:px-0 lg:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Biaya & Ujian
                </button>
                <button role="tab" id="tab-ensiklopedi" aria-controls="ensiklopedi" :aria-selected="activeTab === 'ensiklopedi'" @keydown.right.prevent="$el.nextElementSibling?.focus()" @keydown.left.prevent="$el.previousElementSibling?.focus()" @click="activeTab = 'ensiklopedi'"
                        :class="activeTab === 'ensiklopedi' ? 'bg-[#334EAC] text-white shadow-md font-black' : 'text-slate-600 hover:text-slate-900 font-bold hover:bg-slate-300/40'"
                        class="shrink-0 snap-start whitespace-nowrap px-5 lg:px-0 lg:w-full py-3 rounded-2xl md:rounded-full text-xs md:text-sm transition-all text-center cursor-pointer">
                    Ensiklopedi Sisfor
                </button>
            </div>
        </div>

        <section x-show="activeTab === 'kurikulum'" x-transition x-cloak class="space-y-8" id="kurikulum" role="tabpanel" aria-labelledby="tab-kurikulum">
          @php
              $receiptCatalog = collect($curriculum)->map(fn ($unit) => [
                  'semester' => $unit['semester'], 'courses' => $unit['courses'],
                  'has_module' => !empty($unit['module_path']) && Storage::disk('public')->exists($unit['module_path']),
                  'module_url' => route('modules.download', $unit['semester']),
              ])->values();
          @endphp
          <div x-data="{
              units: @js($receiptCatalog), selected: @js($moduleSemester), kind: 'curriculum',
              get available() { return this.$receipts.curriculumReceipts(this.units, this.selected); },
              get receipt() { return this.available[this.available.material ? this.kind : 'curriculum']; }
          }" @popstate.window="selected = new URLSearchParams(location.search).get('module_semester') || ''">
          <div x-data="reactiveCatalog({ pageName: 'module_page', section: 'kurikulum' })" class="space-y-5">
            <form x-ref="filters" @submit.prevent="submit(false)" method="GET" action="{{ route(request()->routeIs('modules.index') ? 'modules.index' : 'academic.index') }}#kurikulum" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
              @foreach(request()->except(['module_q','module_semester','module_page']) as $key=>$value) @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
              <label class="grid w-full min-w-0 gap-1 text-sm font-semibold">Cari mata kuliah<input name="module_q" type="search" placeholder="Cari nama mata kuliah..." value="{{ $moduleSearch }}" @input.debounce.300ms="submit(true)" class="public-filter"></label>
              <label class="grid w-full min-w-0 gap-1 text-sm font-semibold">Semester<select name="module_semester" @change="selected = $event.target.value; submit(false)" class="public-filter"><option value="">Semua semester</option>@foreach($curriculum as $sem)<option value="{{ $sem['semester'] }}" @selected((string)$sem['semester']===$moduleSemester)>Semester {{ $sem['semester'] }}</option>@endforeach</select></label>
              <button class="h-11 w-full min-w-0 rounded-xl bg-[#334EAC] px-5 font-semibold text-white">Cari</button>
            </form>
            <div x-cloak x-show="available.curriculum || available.material" class="flex flex-wrap items-end gap-2">
              <label x-show="available.material" class="grid gap-1 text-sm font-semibold">Isi gambar
                <select x-model="kind" class="public-filter"><option value="curriculum">Kurikulum</option><option value="material">Materi Kuliah</option></select>
              </label>
              <x-receipt-button />
            </div>
            <x-reactive-results :total="$modules->total()" layout="modules">@include('partials.modules-results')</x-reactive-results>
          </div>
          </div>
        </section>
        <x-jadwal-kuliah :jadwal-data="$jadwalAll" :schedule-classes="$scheduleClasses" />
        @include('partials.exam-schedules')
        @include('partials.academic-calendar')
        @php
            $krsData = $informasi->where('category', 'Panduan KRS & Praktikum');
        @endphp
        <section x-show="activeTab === 'ensiklopedi'" x-transition x-cloak class="space-y-6" aria-label="Panduan KRS">
            <h2 class="text-xl font-bold">Panduan KRS &amp; Praktikum</h2>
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


        </section>

        @php
            $biayaData = $informasi->where('category', 'Biaya & Syarat Ujian');
        @endphp
        <section x-show="activeTab === 'biaya'" x-transition x-cloak class="space-y-6" id="biaya" role="tabpanel" aria-labelledby="tab-biaya">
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
        <section x-show="activeTab === 'ensiklopedi'" x-transition x-cloak class="space-y-6" id="ensiklopedi" role="tabpanel" aria-labelledby="tab-ensiklopedi">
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
                            class="public-copy-button h-11">
                        <x-clipboard-icon />
                        <span aria-live="polite" x-text="copied ? 'Berhasil tersalin' : 'Salin tautan informasi'"></span>
                    </button>

                    <button @click="activeModal = null" class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-full transition-all cursor-pointer">
                        Tutup Informasi
                    </button>
                </div>
            </div>
        </div>

    </main>

    @include('partials.academic-receipt-preview')
    <x-footer />
</x-site-layout>
