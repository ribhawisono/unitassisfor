@props(['inline' => false])

<button type="button"
    x-data="{ show: false }"
    x-init="show = window.scrollY > 320"
    @scroll.window.passive="show = window.scrollY > 320"
    x-cloak x-show="show" x-transition.opacity
    @click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' })"
    class="{{ $inline ? 'my-5 mr-5 self-end' : 'fixed bottom-5 right-5 z-40' }} md:hidden bg-[#334EAC] text-white shadow-lg hover:bg-[#263B82] rounded-full p-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC] focus-visible:ring-offset-2"
    aria-label="Kembali ke atas">
    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 19V5m-7 7 7-7 7 7" />
    </svg>
</button>
