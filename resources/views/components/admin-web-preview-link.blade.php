@props(['routeName', 'parameter', 'published', 'edit' => false])

<a href="{{ route($routeName, $published ? [$parameter] : [$parameter, 'preview' => 1]) }}"
   target="_blank" rel="noopener"
   {{ $attributes->class($edit ? 'rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-[#334EAC] hover:bg-slate-50' : 'px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg text-xs') }}>
    {{ $edit ? 'Lihat di Web' : 'Lihat' }} &rarr;
</a>
