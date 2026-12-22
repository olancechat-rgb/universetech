@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator */
    $window = $paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2));
@endphp
@if ($paginator->hasPages())
  <nav class="pagination" aria-label="Pagination">
    @if ($paginator->onFirstPage())
      <span class="page-item disabled"><a class="page-link" href="#" aria-label="Previous page">‹ Prev</a></span>
    @else
      <a class="page-link" href="{{ $paginator->previousPageUrl() }}" aria-label="Previous page">‹ Prev</a>
    @endif

    @if (! isset($window[1]))
      <a class="page-link" href="{{ $paginator->url(1) }}">1</a>
    @endif

    @foreach ($window as $page => $url)
      @if ($page === $paginator->currentPage())
        <span class="page-item active"><a class="page-link" href="{{ $url }}">{{ $page }}</a></span>
      @else
        <a class="page-link" href="{{ $url }}">{{ $page }}</a>
      @endif
    @endforeach

    @if (! isset($window[$paginator->lastPage()]) && $paginator->lastPage() > 1)
      <span class="page-item"><a class="page-link" href="#">…</a></span>
      <a class="page-link" href="{{ $paginator->url($paginator->lastPage()) }}">{{ $paginator->lastPage() }}</a>
    @endif

    @if ($paginator->hasMorePages())
      <a class="page-link" href="{{ $paginator->nextPageUrl() }}" aria-label="Next page">Next ›</a>
    @else
      <span class="page-item disabled"><a class="page-link" href="#" aria-label="Next page">Next ›</a></span>
    @endif

    <span class="page-info">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }} · {{ number_format($paginator->total()) }} {{ $noun ?? 'products' }}</span>
  </nav>
@endif
