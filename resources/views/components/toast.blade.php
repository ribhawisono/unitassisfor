@php
    $flashes = collect(['success', 'error', 'warning'])->filter(fn ($type) => session()->has($type))
        ->map(fn ($type) => ['type' => $type, 'message' => (string) session($type)])->values();
@endphp
<div x-data="toastNotifications(@js($flashes))" @toast.window="add($event.detail)"
     class="pointer-events-none fixed right-4 top-4 z-[100] w-[calc(100%-2rem)] max-w-sm space-y-3" aria-live="polite" aria-atomic="false">
    <template x-for="item in items" :key="item.id">
        <div class="pointer-events-auto flex items-start gap-3 rounded-xl border bg-white p-4 text-sm text-slate-800 shadow-lg"
             :class="{ 'border-emerald-300': item.type === 'success', 'border-rose-300': item.type === 'error', 'border-amber-300': item.type === 'warning' }"
             :role="item.type === 'error' ? 'alert' : 'status'">
            <p class="min-w-0 flex-1 break-words" x-text="item.message"></p>
            <button type="button" class="shrink-0 rounded p-1 text-slate-600" @click="remove(item.id)" aria-label="Tutup notifikasi">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="m6 6 12 12M6 18 18 6"/></svg>
            </button>
        </div>
    </template>
</div>
