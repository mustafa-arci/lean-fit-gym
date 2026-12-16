@if($pages->hasPages())
    <nav class="pagination" aria-label="Pagination">
        @if($pages->previousPageUrl())<a class="button" href="{{ $pages->previousPageUrl() }}">Previous</a>@endif
        <span>Page {{ $pages->currentPage() }} of {{ $pages->lastPage() }}</span>
        @if($pages->nextPageUrl())<a class="button" href="{{ $pages->nextPageUrl() }}">Next</a>@endif
    </nav>
@endif
