@if ($paginator->hasPages())
    <div class="pagination">
        @if (! $paginator->onFirstPage()) <a class="btn sm gray" href="{{ $paginator->previousPageUrl() }}">السابق</a> @endif
        <span>صفحة {{ $paginator->currentPage() }} من {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages()) <a class="btn sm gray" href="{{ $paginator->nextPageUrl() }}">التالي</a> @endif
    </div>
@endif
