@props(['item', 'id', 'focus', 'mobile' => false])

@php
    $path = trim(parse_url($item['url'], PHP_URL_PATH) ?? '', '/');
    $current = $path === '' ? request()->is('/') : request()->is($path, $path.'/*');
    $dropdown = $item['dropdown'] ?? [];
@endphp

<li class="relative" x-data="{ timer: null,
        get open() { return this.activeDropdown === '{{ $id }}' },
        set open(value) { if (value) this.activeDropdown = '{{ $id }}'; else if (this.open) this.activeDropdown = null; },
        enter() { clearTimeout(this.timer); this.open = true; },
        leave() { clearTimeout(this.timer); this.timer = setTimeout(() => { if (!$el.contains(document.activeElement)) this.open = false; }, 150); },
        destroy() { clearTimeout(this.timer); }
    }"
    @if(!$mobile && $dropdown) @mouseenter="if (matchMedia('(hover: hover)').matches) enter()" @mouseleave="leave()" @endif @click.outside="open = false"
    @keydown.escape="if (open) { $event.preventDefault(); $event.stopPropagation(); open = false; $refs.disclosure.focus() }"
    @focusout="if (!$el.contains($event.relatedTarget)) open = false">
    <div @class(['text-sm font-semibold', 'inline-flex min-h-10 items-center gap-1.5 px-3 py-2 rounded-lg' => !$mobile, 'flex w-full min-w-0 items-center rounded-xl' => $mobile, 'bg-[#334EAC]/10 text-[#334EAC]' => $current])>
        <a href="{{ url($item['url']) }}" @if ($current) aria-current="page" @endif
           @class(['hover:text-[#334EAC]', $focus, 'inline-flex items-center rounded-lg' => !$mobile, 'flex w-full min-w-0 items-center justify-between px-4 py-3 rounded-xl' => $mobile])>
            {{ $item['name'] }}
        </a>
        @if ($dropdown)
            <button type="button" x-ref="disclosure" @click="open = !open"
                    :aria-expanded="open.toString()" aria-controls="{{ $id }}" aria-label="Submenu {{ $item['name'] }}"
                    @class(['inline-flex items-center rounded-lg text-[#334EAC]', $focus, 'shrink-0 p-3' => $mobile])>
                <svg aria-hidden="true" :class="open ? 'rotate-180' : ''" class="w-3.5 h-3.5 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                </svg>
            </button>
        @endif
    </div>
    @if ($dropdown)
        <div x-cloak x-show="open" x-transition.opacity.duration.150ms @class(['absolute end-0 top-full w-56 pt-2' => !$mobile])>
        <ul id="{{ $id }}"
            @class(['space-y-1 rounded-xl bg-white p-2', 'ml-3 border-l border-slate-200' => $mobile, 'border border-slate-200 shadow-lg' => !$mobile])>
            @foreach ($dropdown as $sub)
                @php($active = request()->is(trim(parse_url($sub['url'], PHP_URL_PATH) ?? '', '/')))
                <li>
                    <a href="{{ url($sub['url']) }}" @if ($active) aria-current="page" @endif
                       @class(['hover:bg-[#334EAC]/10 hover:text-[#334EAC]', 'block rounded-lg px-3 py-2' => !$mobile, 'flex w-full items-center justify-between px-4 py-3 rounded-xl' => $mobile, $focus, 'bg-[#334EAC]/10 text-[#334EAC]' => $active])>
                        {{ $sub['name'] }}
                    </a>
                </li>
            @endforeach
        </ul>
        </div>
    @endif
</li>
