@props(['paginator'])
@if ($paginator->hasPages())
    <nav class="pager" aria-label="Halaman hasil">
        @if ($paginator->previousPageUrl())<a class="button button-quiet" rel="prev" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
        <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())<a class="button button-quiet" rel="next" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>@endif
    </nav>
@endif
