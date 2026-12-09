@if ($paginator->hasPages())
@once
<style>
  .pg-nav {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    width: 100%;
  }
  .pg-info {
    font-size: 12px;
    color: var(--text-dim);
  }
  .pg-list {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    max-width: 100%;
  }
  .pg-item {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 8px;
    border-radius: 6px;
    font-size: 12px;
    border: 1px solid var(--border);
    color: var(--text-dim);
    text-decoration: none;
    transition: all 0.15s;
    box-sizing: border-box;
  }
  a.pg-item:hover {
    border-color: var(--accent);
    color: var(--accent);
  }
  .pg-item.is-active {
    font-weight: 700;
    background: var(--accent);
    color: #fff;
    border-color: var(--accent);
  }
  .pg-item.is-disabled {
    opacity: 0.4;
    cursor: not-allowed;
  }
  .pg-ellipsis {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 24px;
    height: 32px;
    font-size: 12px;
    color: var(--text-dim);
  }
  .pg-mobile-summary {
    display: none;
    font-size: 12px;
    font-weight: 600;
    color: var(--text-dim);
    padding: 0 6px;
  }
  @media (max-width: 640px) {
    .pg-nav {
      flex-direction: column;
      align-items: center;
      gap: 8px;
    }
    .pg-list {
      justify-content: center;
    }
    .pg-item {
      min-width: 36px;
      height: 36px;
      font-size: 13px;
    }
  }
  @media (max-width: 480px) {
    .pg-page-num,
    .pg-ellipsis {
      display: none;
    }
    .pg-mobile-summary {
      display: inline-flex;
      align-items: center;
    }
  }
</style>
@endonce

<nav class="pg-nav" aria-label="Pagination Navigation">
  <div class="pg-info">
    Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}
  </div>

  <div class="pg-list">
    {{-- Previous --}}
    @if ($paginator->onFirstPage())
      <span class="pg-item is-disabled" aria-disabled="true" aria-label="Previous">
        <i class="fas fa-chevron-left"></i>
      </span>
    @else
      <a class="pg-item" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous">
        <i class="fas fa-chevron-left"></i>
      </a>
    @endif

    <span class="pg-mobile-summary">
      Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
    </span>

    {{-- Page Numbers --}}
    @foreach ($elements as $element)
      @if (is_string($element))
        <span class="pg-ellipsis">...</span>
      @endif

      @if (is_array($element))
        @foreach ($element as $page => $url)
          @if ($page == $paginator->currentPage())
            <span class="pg-item is-active pg-page-num" aria-current="page">{{ $page }}</span>
          @else
            <a class="pg-item pg-page-num" href="{{ $url }}">{{ $page }}</a>
          @endif
        @endforeach
      @endif
    @endforeach

    {{-- Next --}}
    @if ($paginator->hasMorePages())
      <a class="pg-item" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next">
        <i class="fas fa-chevron-right"></i>
      </a>
    @else
      <span class="pg-item is-disabled" aria-disabled="true" aria-label="Next">
        <i class="fas fa-chevron-right"></i>
      </span>
    @endif
  </div>
</nav>
@endif
