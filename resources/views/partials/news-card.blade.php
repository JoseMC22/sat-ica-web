@php
    /*
     | News card shared by the public news index and the detail page's related
     | columns (artboards 08-noticias-index and 09-detalle-noticia: .newscard
     | with a full-bleed .fig and the 16/24/24 .body). The home teaser card is
     | a different artboard (01-home-balanza, 28px figure inset) and is inlined
     | in welcome.blade.php.
     |
     | Article has no uploaded image field yet, so the figure is a served
     | gradient block with an inline, aria-hidden SVG: decorative, non-content
     | imagery that satisfies the design without inventing photos. Everything
     | is server-rendered; no JavaScript serves the link.
     */
    $article ??= null;
    $headingLevel ??= 2;

    \assert($article instanceof \App\Models\Article);
@endphp
<article class="newscard">
    <div class="fig" role="img" aria-label="Imagen ilustrativa de la noticia">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M4 5h16M4 12h10M4 19h7" stroke="#334da0" stroke-width="2" stroke-linecap="round" />
        </svg>
    </div>

    <div class="body">
        @if ($article->published_at !== null)
            <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->format('d/m/Y') }}</time>
        @endif

        <h{{ $headingLevel }}>
            <a href="{{ route('noticias.show', $article) }}">{{ $article->title }}</a>
        </h{{ $headingLevel }}>

        @if (filled($article->excerpt))
            <p>{{ $article->excerpt }}</p>
        @endif

        <a class="more" href="{{ route('noticias.show', $article) }}">Ver más</a>

        <span class="tag"><i aria-hidden="true"></i>{{ $article->category?->name ?? 'Comunicado' }}</span>
    </div>
</article>
