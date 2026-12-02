<x-admin-layout>
    <x-slot:head>
    <title>Edit Pengurus - Admin Unitas SI</title>
    </x-slot:head>

    <dialog x-data x-init="$el.showModal()" @cancel.prevent="window.location.href = @js($returnUrl)" class="m-auto max-h-[90vh] w-[calc(100%-2rem)] overflow-y-auto backdrop:bg-slate-950/60"><div class="max-w-2xl mx-auto bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
        <div class="flex justify-between items-center border-b pb-4">
            <h1 class="text-xl font-black text-slate-900">Edit Data Pengurus</h1>
            <a href="{{ $returnUrl }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">&larr; Batal</a>
        </div>

        <form action="{{ route('admin.members.update', $member->id) }}" method="POST" enctype="multipart/form-data" data-management-photos x-data="{ period: @js((string) old('period_id', $member->period_id)) }" class="space-y-4">
            @csrf
            @method('PUT')
            @if ($archiveUnlocked)
                <input type="hidden" name="unlock_archive" value="1">
                <p class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950">Arsip terbuka untuk koreksi. Perubahan akan tersimpan pada data kepengurusan.</p>
            @endif

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $member->name) }}" required class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-xs font-bold">
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Jabatan / Role</label>
                <input type="text" name="role" value="{{ old('role', $member->role) }}" required class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-xs font-bold">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Periode</label>
                    <select name="period_id" x-model="period" @change="$refs.division.value = ''" class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-xs font-bold">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ $member->period_id == $p->id ? 'selected' : '' }}>{{ $p->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-bold text-slate-700">Divisi</label>
                    <select name="division_id" x-ref="division" required class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-xs font-bold">
                        <option value="">Pilih divisi</option>
                            @foreach($divisions as $d)
                            <option value="{{ $d->id }}" :disabled="!@js($d->periods->modelKeys()).includes(Number(period))" :hidden="!@js($d->periods->modelKeys()).includes(Number(period))" @selected(old('division_id', $member->division_id) == $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Ganti Foto Formal (Kosongkan jika tidak diubah)</label>
                <input type="file" name="photo_primary" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-management-photo class="w-full bg-slate-50 border rounded-xl p-2 text-xs">
                <p class="text-xs text-slate-600">Format: JPG, JPEG, PNG. Maksimal 8 MB (otomatis dikompres sebelum upload).</p>
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Ganti Foto Pose (Kosongkan jika tidak diubah)</label>
                <input type="file" name="photo_secondary" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-management-photo class="w-full bg-slate-50 border rounded-xl p-2 text-xs">
                <p class="text-xs text-slate-600">Format: JPG, JPEG, PNG. Maksimal 8 MB (otomatis dikompres sebelum upload).</p>
            </div>

            <div class="space-y-1">
                <label class="text-xs font-bold text-slate-700">Tupoksi (Pisahkan koma)</label>
                <input type="text" name="tupoksi" value="{{ is_string(old('tupoksi')) ? old('tupoksi') : implode(', ', $member->tupoksi ?? []) }}" class="w-full bg-slate-50 border rounded-xl px-4 py-2.5 text-xs font-bold">
            </div>

            <button type="submit" class="w-full py-3 bg-[#334EAC] hover:bg-[#334EAC] text-white font-bold rounded-xl text-xs">
                Simpan Perubahan
            </button>
        </form>
    </div>
</dialog><script defer src="{{ asset('js/management-photos.js') }}"></script>
</x-admin-layout>
