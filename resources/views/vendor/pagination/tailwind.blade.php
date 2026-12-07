@if ($paginator->hasPages())
    @php
        $hasPageNumber = method_exists($paginator, 'currentPage');
        $button = 'inline-flex items-center justify-center gap-2 rounded-full border px-5 max-sm:px-1.5 max-sm:gap-1 py-2.5 text-sm font-semibold';
        $enabled = 'group border-slate-300 bg-white text-slate-800 shadow-xs transition-all duration-200 ease-out hover:border-[#334EAC] hover:bg-[#334EAC] hover:text-white hover:-translate-y-0.5 hover:shadow-md hover:shadow-[#334EAC]/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]/30';
        $disabled = 'border-slate-200 bg-slate-50/80 text-slate-400 cursor-not-allowed select-none';
    @endphp

    <nav role="navigation" aria-label="Navigasi halaman" class="mt-6 sm:flex sm:flex-wrap sm:items-center sm:justify-between sm:gap-3">
        @if ($hasPageNumber)
            <p class="hidden text-sm text-slate-500 sm:block">
                @if ($paginator->count())
                    Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}@isset($elements) dari {{ $paginator->total() }}@endisset hasil
                @else
                    Tidak ada hasil di halaman ini
                @endif
            </p>
        @endif

        <div class="flex items-center justify-between gap-1 sm:flex-wrap sm:justify-end sm:gap-2">
            @if ($paginator->onFirstPage())
                <span role="link" aria-disabled="true" class="{{ $button }} {{ $disabled }}">
                    <span aria-hidden="true">&laquo;</span> Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $button }} {{ $enabled }}">
                    <span aria-hidden="true" class="transition-transform duration-200 ease-out group-hover:-translate-x-0.5">&laquo;</span> Sebelumnya
                </a>
            @endif

            @if ($hasPageNumber)
                <span aria-current="page" class="whitespace-nowrap rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700 sm:hidden">
                    Hal. {{ $paginator->currentPage() }}@isset($elements) / {{ $paginator->lastPage() }}@endisset
                </span>
            @endif

            @isset($elements)
                <div class="hidden flex-wrap items-center gap-1 sm:flex">
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="px-2 text-slate-500">{{ $element }}</span>
                        @else
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page" aria-label="Halaman {{ $page }}" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#334EAC] text-sm font-semibold text-white shadow-sm shadow-[#334EAC]/25">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-transparent text-sm font-semibold text-slate-700 transition-all duration-200 hover:border-slate-300 hover:bg-slate-100 hover:text-[#334EAC] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#334EAC]/30">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </div>
            @endisset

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
