@php
    $unlockedPeriod = request()->query('unlock_archive') === '1' ? request()->integer('archive_period') : null;
    $editingPeriod = $periods->firstWhere('id', (int) old('_edit'));
    $initialForm = old();
    $initialForm['unlock_archive'] = $editingPeriod && $editingPeriod->id === $unlockedPeriod ? '1' : '';
    $initialForm['id'] = $editingPeriod?->id;
    $initialForm['clone_from'] = old('clone_from', '');
    $initialForm['is_published'] = (bool) (int) old('is_published', 1);
    $initialAction = $editingPeriod ? route('admin.periods.update', $editingPeriod) : route('admin.periods.store');
@endphp
<x-admin-layout>
<div x-data="{ open: {{ $errors->any() ? 'true' : 'false' }}, form: @js($initialForm), editing: @js($editingPeriod !== null), action: @js($initialAction) }" class="space-y-5">
<header class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl font-black">Periode Kepengurusan</h1><button @click="form={is_published:true, clone_from:''}; editing=false; action='{{ route('admin.periods.store') }}'; open=true" class="rounded-lg bg-[#334EAC] px-4 py-3 text-white">+ Tambah</button></header>
@if(session('success'))<p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('success') }}</p>@endif
<p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">Periode arsip dikunci. Buka kunci periode yang dipilih untuk mengubah data, foto divisi, atau menghapus arsip yang berisi pengurus atau divisi.</p>
<div class="max-w-full overflow-x-auto rounded-xl border bg-white"><table class="w-full min-w-[720px] text-left text-sm"><thead class="bg-slate-50"><tr><th class="p-4">Periode / Kabinet</th><th>Status</th><th>Pengurus / Divisi</th><th>Tindakan</th></tr></thead><tbody>
@forelse($periods as $period)<tr class="border-t"><td class="p-4">{{ $period->name }}<p>{{ $period->cabinet_name }}</p></td><td><span class="rounded-full bg-slate-100 px-3 py-1">{{ $period->status==='active'?'Aktif':'Demisioner' }}</span></td><td>{{ $period->members_count }} / {{ $period->divisions_count }}</td><td class="space-y-2 py-3">
@if($period->is_active || $unlockedPeriod === $period->id)
<button class="text-[#334EAC] underline" @click="form={...{{ Illuminate\Support\Js::from($period) }}, clone_from:'', unlock_archive: @js($period->id === $unlockedPeriod ? '1' : ''), is_published:{{ $period->is_published ? 'true' : 'false' }}}; editing=true; action='{{ route('admin.periods.update',$period) }}'; open=true">Edit</button>
@endif
@if(!$period->is_active)
    <a class="block text-[#334EAC] underline" href="{{ route('admin.periods', $unlockedPeriod === $period->id ? [] : ['archive_period' => $period->id, 'unlock_archive' => 1]) }}">{{ $unlockedPeriod === $period->id ? 'Kunci Kembali Arsip' : 'Buka Kunci Arsip' }}</a><form method="POST" action="{{ route('admin.periods.activate',$period) }}">@csrf<button class="text-[#334EAC] font-semibold">Jadikan Periode Aktif</button></form>
    @if ($unlockedPeriod === $period->id || (!$period->members_count && !$period->divisions_count))
    <x-admin-confirm-action :archive-unlocked="$unlockedPeriod === $period->id" :action="route('admin.periods.destroy', $period)"
        heading="Hapus Periode Kepengurusan" :item="$period->name ?: $period->label"
        consequence="Periode ini, data pengurusnya, dan penugasan divisinya akan dihapus secara permanen."
        trigger="Hapus Periode" class="rounded-lg border border-rose-200 text-rose-700" />
    @endif
@endif</td></tr>@empty<tr><td colspan="4" class="p-6">Tambahkan periode kepengurusan pertama.</td></tr>@endforelse
</tbody></table></div>
<dialog x-ref="modal" x-init="$watch('open', value => {
    if (value && !$el.open) $el.showModal();
    if (!value && $el.open) $el.close();
}); if (open) $el.showModal();" @cancel.prevent="open=false" @close="open=false" @click.self="open=false" class="fixed inset-0 z-50 m-auto max-h-[90vh] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-xl border bg-white p-6 shadow-2xl backdrop:bg-slate-950/60">
<h2 class="mb-4 text-xl font-bold" x-text="editing?'Edit Periode':'Tambah Periode'"></h2>
@if($errors->any())<p role="alert" class="text-red-700">{{ $errors->first() }}</p>@endif
<form method="POST" :action="action" class="space-y-4">@csrf<input type="hidden" name="unlock_archive" :value="form.unlock_archive || ''" :disabled="!form.unlock_archive"><input type="hidden" name="_edit" :value="editing ? form.id : ''"><input type="hidden" name="_method" value="PUT" :disabled="!editing">
@foreach(['name'=>'Nama Periode','cabinet_name'=>'Nama Kabinet','description'=>'Deskripsi'] as $key=>$label)<label class="grid gap-1 text-sm font-semibold">{{ $label }}<input name="{{ $key }}" x-model="form.{{ $key }}" class="w-full rounded-lg border p-3" @required($key==='name')></label>@endforeach
<label class="grid gap-1 text-sm">Salin Struktur Divisi dari Periode Sebelumnya<select name="clone_from" x-model="form.clone_from" class="rounded-lg border p-3"><option value="">Tidak menyalin</option>@foreach($periods as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></label>
<label class="flex items-center gap-2"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" x-model="form.is_published">Publikasikan</label>
<div class="flex justify-end gap-3"><button type="button" @click="open=false" class="rounded-lg border px-4 py-2">Batal</button><button class="rounded-lg bg-[#334EAC] px-4 py-2 text-white">Simpan</button></div></form></dialog>
<section class="space-y-4"><h2 class="text-lg font-bold">Foto Divisi per Periode</h2>
@foreach($periods as $p)
<details class="rounded-xl border bg-white p-4"><summary class="cursor-pointer font-semibold">{{ $p->name ?? $p->label }}</summary>
<div class="mt-4 max-w-full overflow-x-auto"><table class="w-full min-w-[600px] text-left text-sm"><thead><tr><th>Divisi</th><th>Foto saat ini</th><th>Tindakan</th></tr></thead><tbody>
@foreach($p->divisions as $division)<tr class="border-t"><td class="p-3">{{ $division->name }}</td><td class="p-3"><img class="h-16 w-28 rounded-lg object-cover" alt="Foto {{ $division->name }}" src="{{ $division->pivot->banner_image ? (str_starts_with($division->pivot->banner_image,'images/') ? asset($division->pivot->banner_image) : Storage::disk('public')->url($division->pivot->banner_image)) : asset('images/logo-unitas.png') }}"></td><td x-data class="p-3">
@if ($p->is_active || $unlockedPeriod === $p->id)
<button type="button" class="text-[#334EAC] underline" @click="$refs.photo.showModal()">Kelola foto</button>
<dialog x-ref="photo" class="m-auto max-h-[90vh] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-xl bg-white p-6 backdrop:bg-slate-950/60" @click.self="$el.close()">
<h3 class="mb-4 font-bold">{{ $p->name ?? $p->label }} · {{ $division->name }}</h3>
<form method="POST" enctype="multipart/form-data" data-management-photos action="{{ route('admin.periods.banner',[$p,$division->id]) }}" class="space-y-4">@csrf
@if ($unlockedPeriod === $p->id)<input type="hidden" name="unlock_archive" value="1">@endif
<label class="grid gap-2">Foto divisi<input name="banner_image" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-management-photo class="w-full min-w-0"></label>
<p class="text-xs text-slate-600">Format: JPG, JPEG, PNG. Maksimal 8 MB (otomatis dikompres sebelum upload).</p>
<div class="flex flex-wrap gap-3"><button type="button" @click="$refs.photo.close()" class="rounded-lg border px-4 py-2">Batal</button><button class="rounded-lg bg-[#334EAC] px-4 py-2 text-white">Simpan</button><button name="reset" value="1" class="text-red-700 underline">Reset ke logo</button></div></form></dialog>
@else
    <span class="text-slate-600">Foto arsip terkunci</span>
@endif
</td></tr>@endforeach
</tbody></table></div></details>@endforeach</section>
<section class="space-y-4">
    <h2 class="text-lg font-bold">Identitas &amp; Tupoksi Divisi (Global)</h2>
    <p class="text-sm text-slate-600">Perubahan berlaku untuk semua periode yang menggunakan divisi ini.</p>
    @foreach($mandateDivisions as $division)
        @php($bag = $errors->getBag('mandate'.$division->id))
        <details class="rounded-xl border bg-white p-4" @if($bag->any()) open @endif>
            <summary class="cursor-pointer font-semibold">{{ $division->name }}</summary>
            <form method="POST" action="{{ route('admin.divisions.mandate', $division) }}" class="mt-4 grid gap-4">
                @csrf
                @method('PUT')
                <label class="grid gap-1">Nama lengkap divisi
                    <input required maxlength="255" name="full_name" class="rounded-lg border p-2" value="{{ $bag->any() ? old('full_name') : $division->full_name }}">
                </label>
                <label class="grid gap-1">Tupoksi (satu tugas per baris)
                    <textarea required maxlength="10000" name="tupoksi" rows="7" class="rounded-lg border p-2">{{ $bag->any() ? old('tupoksi') : $division->tupoksi }}</textarea>
                </label>
                @foreach($bag->all() as $message)<p class="text-sm text-red-700">{{ $message }}</p>@endforeach
                <button class="justify-self-start rounded-lg bg-[#334EAC] px-4 py-2 text-white">Simpan perubahan</button>
            </form>
        </details>
    @endforeach
</section>
</div><script defer src="{{ asset('js/management-photos.js') }}"></script>
</x-admin-layout>
