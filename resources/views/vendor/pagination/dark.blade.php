@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-between gap-4 border-t border-zinc-800 pt-6">
        <div class="flex flex-1 justify-between sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center rounded-lg border border-zinc-800 bg-zinc-900/50 px-4 py-2 text-sm text-zinc-600 cursor-not-allowed">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-800 transition-colors">
                    Sebelumnya
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex items-center rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-2 text-sm text-zinc-200 hover:bg-zinc-800 transition-colors">
                    Berikutnya
                </a>
            @else
                <span class="inline-flex items-center rounded-lg border border-zinc-800 bg-zinc-900/50 px-4 py-2 text-sm text-zinc-600 cursor-not-allowed">
                    Berikutnya
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
            <p class="text-xs text-zinc-400">
                Menampilkan <span class="font-semibold text-zinc-200">{{ $paginator->firstItem() }}</span>
                sampai <span class="font-semibold text-zinc-200">{{ $paginator->lastItem() }}</span>
                dari <span class="font-semibold text-zinc-200">{{ $paginator->total() }}</span> video
            </p>

            <div class="inline-flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span class="rounded-lg border border-zinc-800 bg-zinc-900/40 px-3 py-1.5 text-xs text-zinc-600 cursor-not-allowed">&laquo;</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg border border-zinc-800 bg-zinc-900 px-3 py-1.5 text-xs text-zinc-300 hover:bg-zinc-800 hover:text-white transition-colors">&laquo;</a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2 py-1.5 text-xs text-zinc-500">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="rounded-lg bg-sky-500 px-3 py-1.5 text-xs font-semibold text-zinc-950">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="rounded-lg border border-zinc-800 bg-zinc-900 px-3 py-1.5 text-xs text-zinc-300 hover:bg-zinc-800 hover:text-white transition-colors">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg border border-zinc-800 bg-zinc-900 px-3 py-1.5 text-xs text-zinc-300 hover:bg-zinc-800 hover:text-white transition-colors">&raquo;</a>
                @else
                    <span class="rounded-lg border border-zinc-800 bg-zinc-900/40 px-3 py-1.5 text-xs text-zinc-600 cursor-not-allowed">&raquo;</span>
                @endif
            </div>
        </div>
    </nav>
@endif
