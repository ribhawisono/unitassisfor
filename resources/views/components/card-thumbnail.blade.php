@props(['src' => null])

<div {{ $attributes->class('relative aspect-[16/10] w-full overflow-hidden bg-slate-100') }}>
    @if ($src)
        <img data-image-fallback loading="lazy" decoding="async" src="{{ $src }}" alt="" class="h-full w-full object-cover object-center">
    @endif
    {{ $slot }}
</div>
