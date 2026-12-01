<x-admin-layout>
    <h1 class="text-2xl font-bold">Pengaturan Website</h1>
    <p class="text-sm text-slate-600">Simpan tiap bagian setelah mengubahnya. Perubahan langsung tampil di halaman publik.</p>
    @php($activeTab = collect($groups)->search(fn($keys) => in_array(old('key'), $keys, true)) ?: 'Identitas')
    <div x-data="{ tab: @js($activeTab) }" class="min-w-0 space-y-6">
        <div class="flex flex-wrap gap-2 overflow-x-auto" role="tablist" aria-label="Bagian pengaturan">
            @foreach($groups as $label=>$keys)
                <button type="button" role="tab" @click="tab = @js($label)" :aria-selected="tab === @js($label)" :class="tab === @js($label) ? 'bg-[#334EAC] text-white' : 'bg-white'" class="rounded-lg border px-4 py-2 text-sm">{{ $label }}</button>
            @endforeach
        </div>
        @foreach($groups as $label=>$keys)
            <section x-show="tab === @js($label)" class="space-y-6" aria-label="{{ $label }}">
                @foreach($keys as $key)
                    <form data-settings-form method="POST" action="{{ route('admin.settings.update') }}" class="min-w-0 space-y-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-6">
                        @csrf @method('PUT')
                        <h2 class="font-bold">{{ ['navigation'=>'Navigasi','hero'=>'Homepage Hero','footer'=>'Footer','profile_unitas'=>'Profil Unitas','profile_prodi'=>'Profil Program Studi'][$key] ?? ucwords(str_replace('_',' ',$key)) }}</h2>
                        <input type="hidden" name="key" value="{{ $key }}">
                        <input type="hidden" name="version" value="{{ $versions[$key] ?? 0 }}">
                        @include('admin.settings.fields',['fields'=>old('key') === $key ? old('value',$values[$key]) : $values[$key], 'prefix'=>'value', 'fieldId'=>$key, 'defaults'=>$defaults[$key]])
                        @if(array_is_list($values[$key]))
                            <label class="flex gap-2 text-sm"><input type="checkbox" name="empty_list" value="1"> Kosongkan daftar ini</label>
                        @endif
                        <button class="rounded-lg bg-[#334EAC] px-5 py-2.5 font-semibold text-white">Simpan bagian</button>
                    </form>
                @endforeach
            </section>
        @endforeach
    </div>
<section class="mt-8 rounded-xl border border-slate-200 bg-white p-5 space-y-4">
    <h2 class="text-lg font-bold">Serah Terima &amp; Backup Data</h2>
    <p class="text-sm text-slate-600">Unduh data untuk serah terima pengurus. Simpan berkas secara terbatas karena memuat data mahasiswa. Foto dan dokumen fisik perlu dicadangkan terpisah.</p>
    <a href="{{ route('admin.settings.export') }}" class="inline-flex rounded-lg bg-[#334EAC] px-4 py-2 text-sm font-semibold text-white">Ekspor Data Serah Terima</a>
    <form action="{{ route('admin.settings.export') }}" method="GET" class="flex flex-wrap items-end gap-3">
        <div class="min-w-0 w-full sm:w-auto"><label for="export-period" class="block text-sm font-semibold mb-2">Arsip Kepengurusan per Periode</label><select id="export-period" name="period" required class="w-full rounded-lg border-slate-200">@foreach(\App\Models\Period::orderByDesc('id')->get() as $period)<option value="{{ $period->id }}">{{ $period->name }}</option>@endforeach</select></div>
        <button class="rounded-lg border border-[#334EAC] text-[#334EAC] px-4 py-2 text-sm font-semibold">Ekspor Kepengurusan per Periode</button>
    </form>
</section>
<section class="mt-8 space-y-4 rounded-xl border border-slate-200 bg-white p-5">
    <h2 class="text-lg font-bold">Pulihkan Snapshot Konten</h2>
    @error('snapshot', 'snapshot')
        <p role="alert" class="text-sm font-semibold text-rose-800">{{ $message }}</p>
    @enderror
    @if ($snapshot)
        <p class="text-sm text-slate-600">
            Versi {{ $snapshot['version'] }} · {{ \Illuminate\Support\Carbon::parse($snapshot['exported_at'])->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
            · {{ $snapshot['records'] }} data · {{ $snapshot['media'] }} berkas media
        </p>
        <x-admin-confirm-action :action="route('admin.settings.snapshot.restore')" method="POST"
            heading="Pulihkan Snapshot Konten" item="Snapshot versi {{ $snapshot['version'] }}"
            consequence="Data dan berkas media yang cocok akan ditimpa oleh snapshot. Cadangkan perubahan di server sebelum memulihkan."
            trigger="Pulihkan Snapshot Konten" confirm="Pulihkan Konten"
            class="min-h-11 rounded-full bg-[#334EAC] text-sm text-white hover:bg-[#293f8b]" />
    @else
        <p class="text-sm text-slate-600">Snapshot konten belum tersedia atau berkasnya tidak lengkap.</p>
    @endif
</section>
</x-admin-layout>
