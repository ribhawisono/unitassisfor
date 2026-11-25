@props(['item', 'id', 'focus', 'mobile' => false])

@php
    $path = trim(parse_url($item['url'], PHP_URL_PATH) ?? '', '/');
    $current = $path === '' ? request()->is('/') : request()->is($path, $path.'/*');
    $dropdown = $item['dropdown'] ?? [];
@endphp

<li class="relative" x-data="{ open: false }" @click.outside="open = false"
    @keydown.escape="if (open) { $event.preventDefault(); $event.stopPropagation(); open = false; $refs.disclosure.focus() }"
    @focusout="if (!$el.contains($event.relatedTarget)) open = false">
    <div @class(['flex items-center rounded-lg', 'justify-between' => $mobile, 'bg-[#334EAC]/10 text-[#334EAC]' => $current])>
        <a href="{{ url($item['url']) }}" @if ($current) aria-current="page" @endif
           class="block rounded-lg px-3 py-2 hover:text-[#334EAC] {{ $focus }}">
            {{ $item['name'] }}
        </a>
        @if ($dropdown)
            <button type="button" x-ref="disclosure" @click="open = !open"
                    :aria-expanded="open.toString()" aria-controls="{{ $id }}" aria-label="Submenu {{ $item['name'] }}"
                    class="rounded-lg px-2 py-2 text-[#334EAC] {{ $focus }}">
                <svg aria-hidden="true" :class="open ? 'rotate-180' : ''" class="size-4 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                </svg>
            </button>
        @endif
    </div>
    @if ($dropdown)
        <ul id="{{ $id }}" x-cloak x-show="open"
            @class(['space-y-1 rounded-xl bg-white p-2', 'ml-3 border-l border-slate-200' => $mobile, 'absolute end-0 top-full mt-1 w-56 border border-slate-200 shadow-lg' => !$mobile])>
            @foreach ($dropdown as $sub)
                @php($active = request()->is(trim(parse_url($sub['url'], PHP_URL_PATH) ?? '', '/')))
                <li>
                    <a href="{{ url($sub['url']) }}" @if ($active) aria-current="page" @endif
                       @class(['block rounded-lg px-3 py-2 hover:bg-[#334EAC]/10 hover:text-[#334EAC]', $focus, 'bg-[#334EAC]/10 text-[#334EAC]' => $active])>
                        {{ $sub['name'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</li>
