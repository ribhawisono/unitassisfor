<p data-result-count class="mb-3 text-sm text-slate-600">{{ $modules->total() }} semester ditemukan</p>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
                @forelse ($modules as $sem)
                    @php
                        $totalSksSemester = collect($sem['courses'])->sum('total_sks');
                    @endphp

                    <div class="relative overflow-hidden rounded-3xl bg-white border border-slate-200 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-[#334EAC]/10 hover:border-[#334EAC] group flex flex-col">
                        <div class="absolute top-0 left-0 w-full h-1.5 bg-[#334EAC] origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-20"></div>

                        <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-5 sm:px-7 border-b bg-slate-50 border-slate-100 relative z-10">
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

                        <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs relative z-10 mt-auto">
                            <span class="text-slate-500 font-medium">Materi Perkuliahan Semester {{ $sem['semester'] }}</span>
                            @if (!empty($sem['module_path']) && Storage::disk('public')->exists($sem['module_path']))
                                <a href="{{ route('modules.download', $sem['semester']) }}" download
                                   class="inline-flex items-center gap-1.5 font-bold text-white bg-[#334EAC] hover:bg-[#334EAC] px-3.5 py-2.5 rounded-full transition-all shadow-sm">
                                    &darr; Download Modul
                                </a>
                            @else
                                <span class="font-bold text-[#334EAC] cursor-not-allowed opacity-60">
                                    Modul Belum Tersedia
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                  <x-catalog-empty-state message="Modul tidak ditemukan."
                      :reset-url="$moduleSearch !== '' || $moduleSemester !== ''
                          ? url()->query(request()->url(), request()->except(['module_q', 'module_semester', 'module_page'])).'#kurikulum'
                          : null" />
                @endforelse
            </div>
{{ $modules->links() }}
