{{-- Administración · Banners — implementación del artboard
     design/sat-ica-admin-banners/02-por-zona.html (dirección B: agrupado por zona).
     Cada zona es una sección con su tamaño, cuántos banners tiene y el peso con
     el que rota lo que está vigente; cada banner es una tarjeta con su estado
     efectivo, su ventana, sus clics y sus acciones.
     Todo lo que se muestra viene calculado del controller: la vista no decide
     estados ni formatos. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Publicidad &middot; Administración SAT Ica</title>

    @php
        $cspNonce = request()->attributes->get('csp_nonce');

        if (is_string($cspNonce) && $cspNonce !== '') {
            \Illuminate\Support\Facades\Vite::useCspNonce($cspNonce);
        }

        $current = 'admin.banners.index';
    @endphp

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="satica-admin">
<header class="topbar">
    <div class="topbar-in">
        <img src="{{ asset('sat_logo.jpeg') }}" alt="Logotipo del SAT Ica" width="34" height="34">
        <div>
            <div class="brandname">SAT Ica</div>
            <div class="brandsub">Administración de contenido</div>
        </div>

        @include('admin._nav', ['current' => $current])

        <div class="topright">
            <span class="user">
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'P', 0, 2)) }}</span>
                {{ auth()->user()->name }}
            </span>
            <form method="POST" action="{{ route('filament.admin.auth.logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="linklike">Salir</button>
            </form>
        </div>
    </div>
</header>

<div class="page">
    <div class="page-head">
        <h1>Banners</h1>
        <p class="counts">
            <b>{{ $zonesTotal }}</b> {{ $zonesTotal === 1 ? 'zona' : 'zonas' }} ·
            <b>{{ $counts['published'] }}</b> {{ $counts['published'] === 1 ? 'publicado' : 'publicados' }} ·
            <b>{{ $counts['draft'] }}</b> en borrador ·
            <b>{{ $counts['expired'] }}</b> {{ $counts['expired'] === 1 ? 'vencido' : 'vencidos' }}
        </p>
        <div class="spacer"></div>
        <a class="btn" href="{{ route('home') }}" target="_blank" rel="noopener">Ver sitio público ↗</a>
        <a class="btn btn-primary" href="{{ route('admin.banners.create') }}">Nuevo banner</a>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="alert" role="alert">{{ session('error') }}</p>
    @endif

    {{-- The home hero is the first slide of the same carousel as the banners of
         the `home-hero` zone, so it lives in this module instead of a menu entry
         of its own. It is singled out from the filters: a search is about
         banners, and the hero is a single editable row. --}}
    @if ($search === '')
        <section class="zone" aria-labelledby="home-hero-principal">
            <div class="zone-head">
                <h2 id="home-hero-principal">Banner principal</h2>
                <span class="size">Portada</span>
                <span class="meta">Primer slide del carrusel &middot; texto, botones y fotografía</span>
            </div>

            <div class="bgrid">
                <article class="bcard">
                    <div class="preview{{ $hero->imageUrl() !== null ? ' has-image' : '' }}" aria-hidden="true">
                        @if ($hero->imageUrl() !== null)
                            <img src="{{ $hero->imageUrl() }}" alt="" loading="lazy" decoding="async">
                        @else
                            <span>{{ $hero->title }}</span>
                            <span>SAT ICA</span>
                        @endif
                    </div>

                    <h3>{{ $hero->title }}</h3>

                    <div class="meta-row">
                        <span class="badge b-pub">
                            <span class="dot"></span>Fijo
                        </span>
                        <span>No rota: abre el carrusel</span>
                    </div>

                    <div class="metrics">
                        <span>{{ $hero->lead }}</span>
                    </div>

                    <div class="zactions">
                        <a class="btn btn-sm" href="{{ route('admin.hero.edit') }}">Editar banner principal</a>
                        <a class="btn btn-sm" href="{{ route('home') }}" target="_blank" rel="noopener">Ver la portada</a>
                    </div>
                </article>
            </div>
        </section>
    @endif

    {{-- Only the search term is bound here; everything else is derived. --}}
    <form class="filters" method="GET" action="{{ route('admin.banners.index') }}" role="search" aria-label="Filtros de banners">
        <div class="f grow">
            <label for="search">Buscar</label>
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Título, texto alternativo o enlace…">
        </div>

        <button class="btn btn-primary" type="submit">Aplicar</button>

        @if ($search !== '')
            <a class="btn" href="{{ route('admin.banners.index') }}">Limpiar</a>
        @endif
    </form>

    @foreach ($sections as $section)
        <section class="zone" aria-labelledby="{{ $section['id'] }}">
            <div class="zone-head">
                <h2 id="{{ $section['id'] }}">{{ $section['name'] }}</h2>
                @if ($section['size'])
                    <span class="size">{{ $section['size'] }}</span>
                @endif
                <span class="meta">{{ $section['meta'] }}</span>
                <span class="order">{{ $section['order'] }}</span>
            </div>

            @if ($section['cards'] === [])
                <div class="zone-empty">
                    <div>
                        <strong>Esta zona no tiene banners.</strong>
                        <p>
                            El espacio queda vacío en el portal. Podés cargar el primero cuando haya una
                            campaña para {{ mb_strtolower($section['name']) }}.
                        </p>
                    </div>
                    <a class="btn btn-sm" href="{{ route('admin.banners.create', $section['zone'] ? ['zone' => $section['zone']->id] : []) }}">Crear banner para esta zona</a>
                </div>
            @else
                <div class="bgrid">
                    @foreach ($section['cards'] as $card)
                        <article class="bcard{{ $card['expired'] ? ' is-expired' : '' }}">
                            <div class="preview{{ $card['expired'] ? ' is-expired' : '' }}{{ $card['imageUrl'] !== null ? ' has-image' : '' }}"
                                 aria-hidden="true">
                                @if ($card['imageUrl'] !== null)
                                    <img src="{{ $card['imageUrl'] }}" alt="" loading="lazy" decoding="async">
                                @else
                                    <span>{{ $card['banner']->title }}</span>
                                    <span>SAT ICA</span>
                                @endif
                            </div>

                            <h3>{{ $card['banner']->title }}</h3>

                            <div class="meta-row">
                                <span class="badge {{ $card['badge'] }}">
                                    <span class="dot"></span>{{ $card['label'] }}
                                </span>
                                <span>{{ $card['window'] }}</span>
                            </div>

                            {{-- Aggregate click counter only: no visitor is identifiable from it, and impressions are not measured (S1). --}}
                            <div class="metrics">
                                @if ($card['hasClicks'])
                                    <span><b>{{ $card['clicks'] }}</b> clics</span>
                                @else
                                    <span>Sin métricas todavía</span>
                                @endif
                            </div>

                            <div class="zactions">
                                <a class="btn btn-sm" href="{{ route('admin.banners.edit', $card['banner']) }}">Editar<span class="sr-only"> {{ $card['banner']->title }}</span></a>

                                @if ($card['canPublish'])
                                    <form method="POST" action="{{ route('admin.banners.publish', $card['banner']) }}">
                                        @csrf
                                        <button class="btn btn-sm" type="submit">Publicar<span class="sr-only"> {{ $card['banner']->title }}</span></button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('admin.banners.destroy', $card['banner']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit">Eliminar<span class="sr-only"> {{ $card['banner']->title }}</span></button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach

    @if ($sections === [])
        <div class="zone-empty">
            <div>
                @if ($search !== '')
                    <strong>No se encontraron banners</strong>
                    <p>Probá con otro término o <a href="{{ route('admin.banners.index') }}">quitá la búsqueda</a>.</p>
                @else
                    <strong>No hay zonas publicitarias definidas</strong>
                    <p>
                        Antes de cargar banners hay que declarar los espacios del portal (hero de la home,
                        banda media, sidebar de noticias y pie de transparencia).
                    </p>
                @endif
            </div>

            @if ($search === '')
                <a class="btn" href="{{ route('admin.banners.create') }}">Nuevo banner</a>
            @endif
        </div>
    @endif
</div>
</body>
</html>
