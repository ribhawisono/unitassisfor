<x-admin-layout>
    <x-slot:head>
    <title>Kelola Pengurus - Admin Unitas SI</title>
    </x-slot:head>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <h1 class="text-3xl font-black text-slate-900">Kelola Struktural Kepengurusan</h1>

                <!-- Filter Tab Periode -->
                <form action="{{ route('admin.members') }}" method="GET" class="flex flex-wrap items-center gap-2 bg-white p-2 rounded-2xl border border-slate-200 shadow-xs">
                    <span class="text-xs font-extrabold text-slate-600 uppercase px-2">Filter Periode:</span>
                    <select name="period_id" onchange="this.form.submit()" class="min-w-0 max-w-full bg-slate-50 border border-slate-200 text-xs font-bold text-[#334EAC] rounded-xl px-3 py-1.5 focus:outline-none cursor-pointer">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ $selectedPeriodId == $p->id ? 'selected' : '' }}>
                                {{ $p->label }} {{ $p->is_active ? '(Aktif)' : '(Demisioner)' }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div x-data class="space-y-4">
            @if ($selectedPeriod && ! $selectedPeriod->is_active)
                <section class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                    <div>
                        <p class="font-semibold">Periode Arsip — Data dikunci secara default untuk menjaga histori kepengurusan.</p>
                        @if ($archiveUnlocked)
                            <p class="mt-1">Arsip terbuka untuk koreksi. Kunci kembali setelah selesai.</p>
                        @endif
                    </div>
                    <a href="{{ route('admin.members', $archiveUnlocked
                        ? ['period_id' => $selectedPeriod->id]
                        : ['period_id' => $selectedPeriod->id, 'unlock_archive' => 1]) }}"
                       class="rounded-lg border border-amber-300 bg-white px-3 py-2 font-bold">
                        {{ $archiveUnlocked ? 'Kunci Kembali Arsip' : 'Buka Kunci untuk Koreksi' }}
                    </a>
                </section>
            @endif
            @if ($canManageMembers)
                <button type="button" @click="$refs.createMember.showModal()" class="rounded-lg bg-[#334EAC] px-4 py-3 text-white">+ Tambah Pengurus</button>
            @endif
            <!-- Tabel Daftar Pengurus -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto shadow-xs" tabindex="0" aria-label="Tabel members">
                <div class="p-4 bg-slate-50 border-b border-slate-200 font-extrabold text-xs text-slate-600">
                    Menampilkan Pengurus: <span class="text-[#334EAC]">{{ $periods->firstWhere('id', $selectedPeriodId)?->label }}</span> (Total: {{ $members->count() }} orang)
                </div>
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase">
                        <tr>
                            <th class="p-4">Foto Formal</th>
                            <th class="p-4">Nama</th>
                            <th class="p-4">Jabatan / Divisi</th>
                            <th class="p-4">Periode</th>
                            @if ($canManageMembers)<th class="p-4 text-right">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($members as $m)
                            <tr class="hover:bg-slate-50">
                                <td class="p-4">
                                    <img src="{{ $m->primaryPortraitUrl() }}"
                                         class="w-10 h-10 rounded-full object-cover border border-slate-200 shadow-xs"
                                         onerror="this.onerror=null;this.src='{{ asset('images/logo-unitas.png') }}'">
                                </td>
                                <td class="p-4 font-bold text-slate-900">{{ $m->name }}</td>
                                <td class="p-4">
                                    <span class="font-bold text-slate-800">{{ $m->role }}</span><br>
                                    <span class="text-slate-600">{{ $m->division?->name }}</span>
                                </td>
                                <td class="p-4 font-semibold text-slate-600">{{ $m->period?->label }}</td>
                                @if ($canManageMembers)
                                <td class="p-4 text-right space-x-2">
                                    <a href="{{ route('admin.members.edit', $archiveUnlocked ? [$m->id, 'unlock_archive' => 1] : [$m->id]) }}" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs">Edit</a>
                                    <form action="{{ route('admin.members.destroy', $m->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus pengurus ini?')">
                                        @csrf
                                        @method('DELETE')
                                        @if ($archiveUnlocked)<input type="hidden" name="unlock_archive" value="1">@endif
                                        <button type="submit" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg text-xs">Hapus</button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManageMembers ? 5 : 4 }}" class="p-8 text-center text-slate-600 font-medium">Belum ada pengurus di periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
@if ($canManageMembers)
<dialog x-ref="createMember" class="m-auto max-h-[90vh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl backdrop:bg-slate-950/60" @click.self="$el.close()">
<button type="button" @click="$refs.createMember.close()" class="m-4 text-[#334EAC]">Batal</button>
            <!-- Form Tambah Pengurus Baru -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs space-y-4">
                <h2 class="text-base font-extrabold text-slate-800">Tambah Pengurus Baru</h2>

                <form action="{{ route('admin.members.store') }}" method="POST" enctype="multipart/form-data" data-management-photos x-data="{ period: @js((string) old('period_id', $selectedPeriodId)) }" class="space-y-4">
                    @csrf
                    @if ($archiveUnlocked)<input type="hidden" name="unlock_archive" value="1">@endif
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Nama Lengkap *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Lorenzo Calvin" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Jabatan / Role *</label>
                            <input type="text" name="role" value="{{ old('role') }}" required placeholder="Contoh: Anggota PSDM" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Periode *</label>
                            <select name="period_id" x-model="period" @change="$refs.division.value = ''" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                                @foreach($formPeriods as $p)
                                    <option value="{{ $p->id }}" {{ $selectedPeriodId == $p->id ? 'selected' : '' }}>{{ $p->label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Divisi *</label>
                            <select name="division_id" x-ref="division" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                                <option value="">Pilih divisi</option>
                            @foreach($divisions as $d)
                                    <option value="{{ $d->id }}" :disabled="!@js($d->periods->modelKeys()).includes(Number(period))" :hidden="!@js($d->periods->modelKeys()).includes(Number(period))" @selected(old('division_id', '') == $d->id)>{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Foto Utama (Normal) *</label>
                            <input type="file" name="photo_primary" required accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-management-photo class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium">
                            <p class="text-xs text-slate-600">Format: JPG, JPEG, PNG. Maksimal 8 MB (otomatis dikompres sebelum upload).</p>
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-700">Foto Pose (Hover Opsional)</label>
                            <input type="file" name="photo_secondary" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-management-photo class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-xs font-medium">
                            <p class="text-xs text-slate-600">Format: JPG, JPEG, PNG. Maksimal 8 MB (otomatis dikompres sebelum upload).</p>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700">Tupoksi (Pisahkan dengan koma)</label>
                        <input type="text" name="tupoksi" value="{{ is_string(old('tupoksi')) ? old('tupoksi') : '' }}" placeholder="Contoh: Mengelola event, Melakukan rekrutmen" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold">
                    </div>

                    <button type="submit" class="px-6 py-2.5 bg-[#334EAC] hover:bg-[#334EAC] text-white font-bold rounded-xl text-xs transition-all">
                        + Simpan Pengurus
                    </button>
                </form>
            </div>

</dialog>
@endif
</div><script defer src="{{ asset('js/management-photos.js') }}"></script>
</x-admin-layout>
