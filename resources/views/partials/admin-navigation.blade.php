<nav class="flex min-w-0 flex-1 flex-col gap-4 text-sm" aria-label="Navigasi admin">
    @foreach($groups as $heading => $indexes)
        @php($expanded = collect($indexes)->contains(fn($index) => $isActive($links[$index])))
        <section x-data="{ expanded: {{ $expanded ? 'true' : 'false' }} }" aria-label="{{ $heading }}">
            @if($heading === 'Utama')
                <h2 class="px-3 py-2 text-xs font-bold uppercase tracking-wide text-slate-400">{{ $heading }}</h2>
            @else
                <button type="button" @click="expanded = !expanded" :aria-expanded="expanded.toString()" aria-controls="{{ $placement }}-group-{{ $loop->index }}" class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left text-sm font-semibold uppercase tracking-wide text-slate-400 hover:bg-[#16223A] focus-visible:ring-2 focus-visible:ring-[#4F6EE0]">
                    <span>{{ $heading }}</span>
                    <svg aria-hidden="true" :class="expanded ? 'rotate-180' : ''" class="h-4 w-4 shrink-0 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
            @endif
            <div id="{{ $placement }}-group-{{ $loop->index }}" @if($heading !== 'Utama') x-show="expanded" x-cloak @endif class="space-y-1">
                @foreach($indexes as $index)
                    @php($link = $links[$index])
                    <a href="{{ route($link[0], isset($link[3]) && $link[0] !== 'admin.academic.schedules' ? ['kind'=>$link[3]] : []) }}" @if($isActive($link)) aria-current="page" @endif @class(['block rounded-xl px-3 py-2 text-sm leading-5 focus-visible:ring-2 focus-visible:ring-[#4F6EE0]', 'bg-[#334EAC] text-white shadow-sm shadow-[#334EAC]/30'=>$isActive($link), 'text-slate-300 hover:bg-[#16223A] hover:text-white'=>!$isActive($link)])>{{ $link[2] }}</a>
                @endforeach
            </div>
        </section>
    @endforeach
    <div class="mt-auto border-t border-[#1E293B] pt-3">
        <a href="{{ url('/') }}" class="block rounded-xl px-3 py-2 text-sm text-slate-300 hover:bg-[#16223A] hover:text-white">Lihat Website</a>
        <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="rounded-xl px-3 py-2 text-sm text-rose-300 hover:bg-[#16223A]">Keluar</button></form>
    </div>
</nav>
