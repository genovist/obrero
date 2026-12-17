@if($paginator->hasPages())
<nav class="row" style="margin-top:16px" aria-label="Pages">
  @if($paginator->onFirstPage())<span class="btn small" aria-disabled="true">← Previous</span>@else<a class="btn small" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Previous</a>@endif
  <span class="small muted">Page {{ $paginator->currentPage() }}</span>
  @if($paginator->hasMorePages())<a class="btn small" href="{{ $paginator->nextPageUrl() }}" rel="next">Next →</a>@else<span class="btn small" aria-disabled="true">Next →</span>@endif
</nav>
@endif
