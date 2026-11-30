@php
    /*
     | Brand-styled pagination links (artboard 08-noticias-index .pages/.cur/
     | .gap). Only the immediate page window is rendered, as plain links and
     | spans: no JS, and Spanish labels so the control never depends on icons.
     | On the first page the previous control is an aria-disabled span so the
     | 44px hit area stays stable.
     */
    $articles = $articles ?? null;
    $total = (int) $articles->lastPage();
    $current = (int) $articles->currentPage();

    // A small, deterministic window around the current page.
    $pages = collect(range(1, $total))
        ->filter(static fn (int $page): bool => $page === 1
            || $page === $total
            || abs($page - $current) <= 1)
        ->values();
@endphp
@if ($articles->hasPages())
    <nav class="pages" aria-label="Paginación de noticias">
        @if ($articles->onFirstPage())
            <span aria-disabled="true">← Anterior</span>
        @else
            <a href="{{ $articles->previousPageUrl() }}" rel="prev">← Anterior</a>
        @endif

        @foreach ($pages as $index => $page)
            @if ($index > 0 && $page - $pages[$index - 1] > 1)
                <span class="gap" aria-hidden="true">…</span>
            @endif

            @if ($page === $current)
                <span class="cur" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $articles->url($page) }}">{{ $page }}</a>
            @endif
        @endforeach

        @if ($articles->hasMorePages())
            <a href="{{ $articles->nextPageUrl() }}" rel="next">Siguiente →</a>
        @else
            <span aria-disabled="true">Siguiente →</span>
        @endif
    </nav>
@endif
