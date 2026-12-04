@php
    /*
     | News card shared by the public news index and the detail page's related
     | columns (artboards 08-noticias-index and 09-detalle-noticia: .newscard
     | with a full-bleed .fig and the 16/24/24 .body). The home teaser card is
     | a different artboard (01-home-balanza, 28px figure inset) and is inlined
     | in welcome.blade.php.
     |
     | Article carries its own photograph (`image_path`, uploaded from the press
     | panel and re-encoded to WebP by App\Services\SecureFileUpload). When it
     | has one the figure is that photo, cropped and lazily loaded; without one
     | it stays the served gradient block with an inline, aria-hidden SVG:
     | decorative, non-content imagery that satisfies the design without
     | inventing photos, and never a broken-image icon. Everything is
     | server-rendered; no JavaScript serves the link.
     */
    $article ??= null;
    $headingLevel ??= 2;

    \assert($article instanceof \App\Models\Article);

    $imageUrl = $article->imageUrl();
@endphp
<article class="newscard">
    @if ($imageUrl !== null)
        <div class="fig">
            {{-- Alt is empty on purpose: the headline immediately below names
                 the news item, so repeating it here would double-announce it. --}}
            <img src="{{ $imageUrl }}" alt="" loading="lazy">
        </div>
    @else
        <div class="fig" role="img" aria-label="Imagen ilustrativa de la noticia">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M4 5h16M4 12h10M4 19h7" stroke="#334da0" stroke-width="2" stroke-linecap="round" />
            </svg>
        </div>
    @endif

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
