@props(['kind'])
<nav aria-label="Filter status publikasi" class="my-4 flex flex-wrap gap-2">
    @foreach (['' => 'Semua', 'published' => 'Terbit', 'draft' => 'Draft', 'archived' => 'Diarsipkan'] as $value => $label)
        <a href="{{ route('admin.'.$kind, $value ? ['status' => $value] : []) }}"
           @if(request('status', '') === $value) aria-current="page" @endif
           class="rounded-full border px-4 py-2 text-sm font-semibold {{ request('status', '') === $value ? 'border-[#334EAC] bg-[#334EAC] text-white' : 'border-[#263656] bg-[#16223A] text-[#CBD5E1]' }}">{{ $label }}</a>
    @endforeach
</nav>
