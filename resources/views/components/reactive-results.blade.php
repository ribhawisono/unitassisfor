@props(['total' => 0, 'layout' => 'catalog'])

<div class="relative space-y-4" :aria-busy="loading.toString()">
    <p x-cloak x-show="loading" role="status" class="text-sm text-slate-600">Memuat hasil…</p>

    <div x-cloak x-show="loading" aria-hidden="true" class="grid grid-cols-1 gap-8 md:grid-cols-2 {{ $layout === 'modules' ? 'lg:grid-cols-2' : 'lg:grid-cols-3' }}">
        <div class="h-[390px] animate-pulse rounded-2xl border border-slate-200 bg-slate-100 motion-reduce:animate-none"></div>
        <div class="hidden h-[390px] animate-pulse rounded-2xl border border-slate-200 bg-slate-100 motion-reduce:animate-none md:block"></div>
        @if ($layout !== 'modules')
            <div class="hidden h-[390px] animate-pulse rounded-2xl border border-slate-200 bg-slate-100 motion-reduce:animate-none lg:block"></div>
        @endif
    </div>

    <p class="sr-only" aria-live="polite" aria-atomic="true" x-text="announcement">{{ $total }} hasil ditemukan</p>
    <p x-cloak x-show="error" role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        Hasil belum dapat diperbarui.
        <button type="button" @click="retry()" class="font-semibold underline">Coba lagi</button>
    </p>

    <div x-ref="results" @click="paginate($event)" :class="loading ? 'opacity-50' : ''">{{ $slot }}</div>
</div>
