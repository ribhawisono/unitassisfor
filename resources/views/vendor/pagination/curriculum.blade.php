@if ($paginator->hasPages())
    @php
        $button = 'inline-flex items-center justify-center gap-2 rounded-full border px-5 py-2.5 text-sm font-medium';
        $enabled = 'group border-slate-200 bg-white text-slate-700 transition-all duration-200 ease-out hover:border-[#334EAC] hover:bg-[#334EAC]/5 hover:text-[#334EAC] hover:-translate-y-0.5 hover:shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]/20';
        $disabled = 'bg-slate-50 border-slate-200/80 text-slate-400 cursor-not-allowed opacity-60';
    @endphp

    <nav role="navigation" aria-label="Paginasi kurikulum" class="mt-6 flex flex-wrap items-center justify-center gap-3 sm:justify-between">
        <p class="hidden text-sm text-slate-600 sm:block">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} semester
        </p>

        <div class="flex flex-wrap items-center justify-center gap-2">
            @if ($paginator->onFirstPage())
                <span role="link" aria-disabled="true" class="{{ $button }} {{ $disabled }}">
                    <span aria-hidden="true">&laquo;</span> Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $button }} {{ $enabled }}">
                    <span aria-hidden="true" class="transition-transform duration-200 ease-out group-hover:-translate-x-0.5">&laquo;</span> Sebelumnya
                </a>
            @endif

            <div class="hidden items-center gap-1 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2 text-slate-500">{{ $element }}</span>
                    @else
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" aria-label="Halaman {{ $page }}" class="rounded-full bg-[#334EAC]/5 px-3 py-2 text-sm font-semibold text-[#334EAC]">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="rounded-full px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-[#334EAC] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]/20">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $button }} {{ $enabled }}">
                    Berikutnya <span aria-hidden="true" class="transition-transform duration-200 ease-out group-hover:translate-x-0.5">&raquo;</span>
                </a>
            @else
                <span role="link" aria-disabled="true" class="{{ $button }} {{ $disabled }}">
                    Berikutnya <span aria-hidden="true">&raquo;</span>
                </span>
            @endif
        </div>
    </nav>
@endif
