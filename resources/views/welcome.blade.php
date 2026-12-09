@extends('layouts.public')

@section('title', 'Inicio')
@section('description', 'Sitio web institucional del SAT Ica: información institucional, noticias, normativa y transparencia.')

@section('content')
    @php
        /*
         | Public home — `<main>` of artboard design/sat-ica-public/01-home-balanza.html
         | ported 1:1: the same element tree and the same class names
         | (.hero / .hero-grid / .hero-panel / .quick / .sec-head / .news-grid /
         | .news-card / .fig / .body / .more / .tag / .contact-grid / .contact-card),
         | whose styles live in resources/css/app.css `@layer components`.
         |
         | Artboard fixture copy is not copied: the institutional names, hero copy
         | and quick-access targets come from the application, and the news cards
         | are rendered from the real $featuredNews collection (three newest
         | published items, or a friendly empty state).
         |
         | Only rules the artboard expresses through `section`/`#noticias`/`#contacto`
         | id selectors have no ported component class, so they are reproduced with
         | utilities: 64px band padding (pt-16), the artboard's 104px news/contact
         | bottom padding (pb-[104px]), ink-50 band background and 48px band rhythm
         | (mb-12), and the 96px anchor offset that keeps the sticky header off the
         | section heading (scroll-mt-24).
         |
         | The layout owns $siteName/$siteLegalName, but a child view renders before
         | the layout, so the two defaults are declared here for direct use.
         */
        $siteName ??= 'SAT ICA';
        $siteLegalName ??= 'Servicio de Administración Tributaria de Ica';
    @endphp

    {{-- Hero: the page's only <h1>; .hero carries the 160deg brand gradient over
         the carousel. Slide 1 is the main banner: its photograph, the title, the
         lead and the two calls to action come from the editable hero row
         (`admin/banner-principal`), and the frontis photograph is only the
         fallback while nobody uploaded one. The banners of the `home-hero` zone
         follow it, in display order, with an editable "ver más" link that may
         point outside the site. --}}
    <section class="hero" aria-labelledby="hero" data-hero-carousel data-hero-interval="7000">
        <div class="hero-media">
            <img class="hero-shot is-active"
                 src="{{ $hero->imageUrl() ?? asset(\App\Models\HeroSection::FALLBACK_IMAGE) }}"
                 alt=""
                 fetchpriority="high"
                 decoding="async"
                 data-hero-slide>

            @foreach ($heroBanners as $banner)
                <img class="hero-shot"
                     src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path) }}"
                     alt=""
                     loading="lazy"
                     decoding="async"
                     data-hero-slide>
            @endforeach
        </div>

        <div class="wrap hero-grid">
            <div>
                <p class="eyebrow">{{ $siteLegalName }}</p>
                <h1 id="hero" class="mb-4 text-[clamp(34px,4vw,52px)] font-bold leading-[1.08] tracking-[-.02em] text-balance">
                    {{ $hero->title }}
                </h1>
                <p class="lead">
                    {{ $hero->lead }}
                </p>
                <div class="cta-row">
                    <a class="btn btn-secondary" href="{{ $hero->primary_cta_url }}">{{ $hero->primary_cta_label }}</a>
                    <a class="btn btn-onDark" href="{{ $hero->secondary_cta_url }}">{{ $hero->secondary_cta_label }}</a>
                </div>
            </div>

            <div class="hero-panel">
                <h2>Accesos institucionales</h2>
                <div class="quick">
                    <a href="{{ route('about.public') }}"><i aria-hidden="true"></i><span>Quiénes somos: misión, visión y valores</span></a>
                    <a href="{{ route('noticias.index') }}"><i aria-hidden="true"></i><span>Noticias y comunicados oficiales</span></a>
                    <a href="{{ route('transparencia.public') }}"><i aria-hidden="true"></i><span>Portal de transparencia</span></a>
                </div>
            </div>
        </div>

        @if ($heroBanners->isNotEmpty())
            <div class="wrap hero-foot" data-hero-controls>
                <div class="hero-dots" role="group" aria-label="Imágenes del carrusel">
                    <button type="button" class="hero-dot" data-hero-dot aria-current="true"
                            aria-label="Mostrar la imagen institucional"></button>

                    @foreach ($heroBanners as $banner)
                        <button type="button" class="hero-dot" data-hero-dot aria-current="false"
                                aria-label="Mostrar el aviso {{ $loop->iteration }}: {{ $banner->title }}"></button>
                    @endforeach
                </div>

                @foreach ($heroBanners as $index => $banner)
                    @php
                        $host = \is_string($banner->link_url) ? \parse_url($banner->link_url, PHP_URL_HOST) : null;
                        $external = \is_string($host) && $host !== ''
                            && \mb_strtolower($host) !== \mb_strtolower(request()->getHost());
                    @endphp

                    @if ($banner->hasDestination())
                        <a class="btn btn-onDark hero-more"
                           href="{{ route('banners.click', $banner) }}"
                           data-hero-more="{{ $index + 1 }}"
                           @if ($external) target="_blank" rel="noopener noreferrer" @endif>{{ $banner->linkLabel() }}</a>
                    @endif
                @endforeach

                <button type="button" class="hero-pause" data-hero-pause aria-pressed="false"
                        aria-label="Pausar el carrusel">
                    <span data-hero-pause-label>Pausar</span>
                </button>
            </div>
        @endif
    </section>

    {{-- Noticias band: .sec-head + .news-grid of home-flavoured news cards. --}}
    <section id="noticias" class="wrap mb-12 scroll-mt-24 bg-ink-50 pt-16 pb-[104px]" aria-labelledby="noticias-titulo">
        <div class="sec-head">
            <span class="eyebrow">Actualidad</span>
            <h2 id="noticias-titulo">Noticias</h2>
            <p>Comunicados, campañas y avisos oficiales de la institución.</p>
        </div>

        @if ($featuredNews->isEmpty())
            <div class="max-w-prose">
                <x-card>
                    <p class="text-fluid-lead font-semibold text-ink-900">Todavía no hay noticias publicadas.</p>
                    <p>Las noticias aparecerán aquí en cuanto el equipo institucional las publique.</p>
                </x-card>
            </div>
        @else
            <div class="news-grid">
                @foreach ($featuredNews as $noticia)
                    {{--
                        Home card inlined on purpose: the artboard's card (:figure.fig,
                        :div.body, :time, :h3>a, :p, :a.more, :span.tag) differs from the
                        shared news-index card partial, which the index page owns.
                        With a featured image the figure shows that photograph inside the
                        same inset frame; without one it keeps the decorative SVG.
                    --}}
                    <article class="news-card">
                        @if ($noticia->imageUrl() !== null)
                            <figure class="fig fig-photo">
                                <img src="{{ $noticia->imageUrl() }}"
                                     alt=""
                                     loading="lazy"
                                     decoding="async">
                            </figure>
                        @else
                            <figure class="fig" role="img" aria-label="Imagen ilustrativa del aviso">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M4 5h16M4 12h10M4 19h7" stroke="#334da0" stroke-width="2" stroke-linecap="round" />
                                </svg>
                            </figure>
                        @endif
                        <div class="body">
                            @if ($noticia->published_at !== null)
                                <time datetime="{{ $noticia->published_at->toDateString() }}">{{ $noticia->published_at->format('d/m/Y') }}</time>
                            @endif
                            <h3>
                                <a href="{{ route('noticias.show', $noticia) }}">{{ $noticia->title }}</a>
                            </h3>
                            @if (filled($noticia->excerpt))
                                <p>{{ $noticia->excerpt }}</p>
                            @endif
                            <a class="more" href="{{ route('noticias.show', $noticia) }}">Ver más</a>
                            <span class="tag"><i aria-hidden="true"></i>{{ $noticia->category?->name ?? 'Comunicado' }}</span>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Contacto band: same rhythm as the news band. --}}
    <section id="contacto" class="wrap mb-12 scroll-mt-24 bg-ink-50 pt-16 pb-[104px]" aria-labelledby="contacto-titulo">
        <div class="sec-head">
            <span class="eyebrow">Atención al ciudadano</span>
            <h2 id="contacto-titulo">Contacto</h2>
            <p>Canales oficiales de atención de la institución.</p>
        </div>

        <div class="contact-grid">
            <section class="contact-card">
                <h3>Sede Central</h3>
                <address>
                    <strong>{{ $siteLegalName }}</strong><br>
                    AV JOSE MATIAS MANZANILLA NRO 421 - URB SAN MIGUEL - Ica - Ica - Ica - Perú
                </address>
                <p>
                    <a href="{{ route('contact.map') }}">Ver mapa <span aria-hidden="true">↗</span></a>
                </p>
                <p>
                    <strong>Correo de la Secretaría General</strong><br>
                    <a href="mailto:sgerencia@satica.gob.pe">sgerencia@satica.gob.pe</a>
                </p>
            </section>

            <section class="contact-card">
                <h3>Horario de atención</h3>
                <p>De lunes a viernes de 8:00 a. m. a 4:30 p. m.</p>
                <p>
                    <strong>Horario de atención de mesa de partes</strong><br>
                    De lunes a viernes de 8:00 a. m. a 4:30 p. m.
                </p>
            </section>
        </div>
    </section>
@endsection
