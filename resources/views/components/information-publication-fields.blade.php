@props(['info' => null])

@php($status = old('status', $info?->status ?? 'published'))
<fieldset x-data="{ publicationStatus: @js($status) }" class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <legend class="mb-3 text-sm font-semibold text-slate-900">Publikasi</legend>
    <div class="space-y-1">
        <label for="information-status" class="text-xs font-bold text-slate-700">Status publikasi</label>
        <select id="information-status" name="status" x-model="publicationStatus" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold">
            <option value="published" @selected($status === 'published')>Terbit</option>
            <option value="draft" @selected($status === 'draft')>Draf</option>
            <option value="scheduled" @selected($status === 'scheduled')>Terjadwal</option>
        </select>
    </div>
    <div x-show="publicationStatus === 'scheduled'" x-cloak class="space-y-1">
        <label for="information-published-at" class="text-xs font-bold text-slate-700">Tanggal dan waktu tayang (WIB)</label>
        <input id="information-published-at" type="datetime-local" name="published_at"
               value="{{ old('published_at', $info?->published_at?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}"
               :required="publicationStatus === 'scheduled'" :disabled="publicationStatus !== 'scheduled'"
               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold">
    </div>
    <label class="flex items-center gap-2 text-xs font-bold text-slate-700 md:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $info?->is_active ?? true))
               class="h-4 w-4 rounded border-slate-300 text-[#334EAC] focus:ring-[#334EAC]">
        Tampilkan di Homepage (Status Aktif)
    </label>
</fieldset>
