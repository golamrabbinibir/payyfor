@if ($paginator->hasPages())
    <div>
        @if (! $paginator->onFirstPage())
            <a class="btn light" href="{{ $paginator->previousPageUrl() }}">&larr; Newer</a>
        @endif
        <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn light" href="{{ $paginator->nextPageUrl() }}">Older &rarr;</a>
        @endif
    </div>
@endif
