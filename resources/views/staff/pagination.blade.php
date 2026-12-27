@if ($paginator->hasPages())
    <nav class="pagination actions" aria-label="Halaman data staf">
        @if ($paginator->onFirstPage())
            <span class="btn small muted" aria-disabled="true">Sebelumnya</span>
        @else
            <a class="btn small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="muted" aria-hidden="true">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="btn small primary" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="btn small" href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="btn small" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>
        @else
            <span class="btn small muted" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
