{{-- Overrides Laravel's default paginator view: $items->links() is styled with the Winup design system. --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
        <p class="text-sm text-slate-600">
            Showing <span class="font-semibold text-navy-900">{{ $paginator->firstItem() }}</span> to
            <span class="font-semibold text-navy-900">{{ $paginator->lastItem() }}</span> of
            <span class="font-semibold text-navy-900">{{ $paginator->total() }}</span> results
        </p>
        <ul class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <li><span class="block rounded-lg px-3 py-2 text-sm text-slate-400" aria-disabled="true">Previous</span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700">Previous</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="block px-2 py-2 text-sm text-slate-400">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="hidden sm:block">
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="block min-w-9 rounded-lg bg-brand-600 px-3 py-2 text-center text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Go to page {{ $page }}" class="block min-w-9 rounded-lg px-3 py-2 text-center text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700">Next</a></li>
            @else
                <li><span class="block rounded-lg px-3 py-2 text-sm text-slate-400" aria-disabled="true">Next</span></li>
            @endif
        </ul>
    </nav>
@endif
