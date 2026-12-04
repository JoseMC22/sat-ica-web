@extends('layouts.public')

@section('title', $article->title)
@section('description', $article->excerpt ?? 'Noticia oficial de la Superintendencia de Administración Tributaria de Ica.')

@section('content')
    @php
        /*
         | Public news detail, markup and classes taken verbatim from artboard
         | 09-detalle-noticia (.articlewrap > .eyebrow + .page-title + .meta +
         | .artfig + content + .backline, then section.related > .wrap >
         | .relcols). This route only receives published articles (aborted 404
         | otherwise) and `content` is the module's single rich field,
         | purified on write by App\Rules\SafeInput(allowHtml: true), so it
         | renders as sanitized HTML (S3). When the news item carries its own
         | photograph (.artfig) it is the task's image; without one .artfig is
         | the artboard's gradient plate with a decorative, aria-hidden SVG, so
         | the page never shows a broken-image icon (S5).
         */
        $imageUrl = $article->imageUrl();
    @endphp
    <article aria-labelledby="noticia-titulo">
        <div class="articlewrap">
            <p class="eyebrow">Actualidad</p>

            <h1 id="noticia-titulo" class="page-title">{{ $article->title }}</h1>

            <div class="meta">
                @if ($article->published_at !== null)
                    <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->format('d/m/Y') }}</time>
                @endif

                <span class="tag"><i aria-hidden="true"></i>{{ $article->category?->name ?? 'Comunicado' }}</span>
            </div>

            @if ($imageUrl !== null)
                <div class="artfig">
                    {{-- Alt is empty on purpose: the headline above names the
                         news item, so repeating it would double-announce it. --}}
                    <img src="{{ $imageUrl }}" alt="">
                </div>
            @else
                <div class="artfig" role="img" aria-label="Imagen ilustrativa del aviso">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 3v18M5 8h14" stroke="#334da0" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </div>
            @endif

            @if (filled($article->excerpt))
                <p>{{ $article->excerpt }}</p>
            @endif

            {!! $article->content !!}

            <div class="backline">
                <a href="{{ route('noticias.index') }}">← Volver a todas las noticias</a>
            </div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="related" aria-labelledby="rel-titulo">
            <div class="wrap">
                <h2 id="rel-titulo">Otras noticias</h2>

                <div class="relcols">
                    @foreach ($related as $item)
                        @include('partials.news-card', ['article' => $item, 'headingLevel' => 2])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
