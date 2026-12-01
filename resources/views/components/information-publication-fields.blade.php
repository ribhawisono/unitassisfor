@props(['info' => null])

@php($status = old('status', $info?->status ?? 'published'))
<div x-data="{ publicationStatus: @js($status) }" class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div class="space-y-1">
        <label for="information-status" class="text-xs font-bold text-slate-700">Status publikasi</label>
        <select id="information-status" name="status" x-model="publicationStatus" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold">
            <option value="published" @selected($status === 'published')>Terbitkan Langsung</option>
            <option value="draft" @selected($status === 'draft')>Simpan sebagai Draft</option>
            <option value="scheduled" @selected($status === 'scheduled')>Jadwalkan Tayang</option>
        </select>
    </div>
    <div x-show="publicationStatus === 'scheduled'" x-cloak class="space-y-1">
        <label for="information-published-at" class="text-xs font-bold text-slate-700">Tanggal dan waktu tayang (WIB)</label>
        <input id="information-published-at" type="datetime-local" name="published_at"
               value="{{ old('published_at', $info?->published_at?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}"
               :required="publicationStatus === 'scheduled'" :disabled="publicationStatus !== 'scheduled'"
               class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold">
    </div>
</div>
