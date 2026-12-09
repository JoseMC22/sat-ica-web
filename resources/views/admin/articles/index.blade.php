{{-- Administración · Noticias — implementación del artboard
     design/sat-ica-admin-articles/01-bandeja-tabla.html (bandeja editorial).
     Tabla densa para trabajo repetido, con la barra de módulos del área de
     prensa y el alta de artículos como panel completo al pie.
     Cada control corresponde a un parámetro validado por el controller:
     search, status, sort, direction, page. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Noticias &middot; Administración SAT Ica</title>

    @php
        $cspNonce = request()->attributes->get('csp_nonce');

        if (is_string($cspNonce) && $cspNonce !== '') {
            \Illuminate\Support\Facades\Vite::useCspNonce($cspNonce);
        }

        $statusLabels = ['draft' => 'Borrador', 'published' => 'Publicado', 'archived' => 'Archivado'];
        $statusClass  = ['draft' => 'b-draft', 'published' => 'b-pub', 'archived' => 'b-arch'];

        $current = 'admin.articles.index';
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
        <h1>Noticias</h1>
        <p class="counts">
            <b>{{ $counts['published'] }}</b> publicadas ·
            <b>{{ $counts['draft'] }}</b> en borrador ·
            <b>{{ array_sum($counts) }}</b> en total
        </p>
        <div class="spacer"></div>
        {{-- Categories are a tool of this module: they are reached from the
             tray, like the home hero from the banners listing (S3). --}}
        <a class="btn" href="{{ route('admin.categories.index') }}">Categorías</a>
        <a class="btn" href="{{ route('noticias.index') }}" target="_blank" rel="noopener">Ver sitio público ↗</a>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="alert" role="alert">
            <strong>No se pudo guardar el artículo.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filters: bound parameters only, the whitelist lives server side. --}}
    <form class="filters" method="GET" action="{{ route('admin.articles.index') }}" role="search" aria-label="Filtros de noticias">
        <div class="f grow">
            <label for="search">Buscar</label>
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Título, slug o resumen…">
        </div>

        <div class="f">
            <label for="status">Estado</label>
            <select id="status" name="status">
                <option value="" @selected($status === null)>Todos</option>
                @foreach ($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="f">
            <label for="sort">Ordenar por</label>
            <select id="sort" name="sort">
                @foreach ($sortable as $column => $label)
                    <option value="{{ $column }}" @selected($sort === $column)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="f">
            <label for="direction">Dirección</label>
            <select id="direction" name="direction">
                <option value="DESC" @selected($direction === 'DESC')>Descendente</option>
                <option value="ASC" @selected($direction === 'ASC')>Ascendente</option>
            </select>
        </div>

        <button class="btn btn-primary" type="submit">Aplicar</button>

        @if ($search !== '' || $status !== null)
            <a class="btn" href="{{ route('admin.articles.index') }}">Limpiar</a>
        @endif
    </form>

    <div class="layout">
        <div class="card-table">
            <table>
                <caption>Artículos ({{ $articles->total() }} {{ $articles->total() === 1 ? 'resultado' : 'resultados' }})</caption>
                <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Slug</th>
                    <th scope="col">Categoría</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Publicado</th>
                    <th scope="col">Acciones</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($articles as $article)
                    <tr>
                        <td class="t-title">
                            <div class="t-main">
                                @if (filled($thumbnail = $article->imageUrl()))
                                    <img
                                        src="{{ $thumbnail }}"
                                        alt=""
                                        width="72"
                                        height="40"
                                        loading="lazy"
                                        decoding="async"
                                        class="thumb"
                                    >
                                @endif
                                <div class="t-copy">
                                    {{ $article->title }}
                                    @if ($article->excerpt)
                                        <small>{{ \Illuminate\Support\Str::limit($article->excerpt, 70) }}</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td><span class="slug">{{ $article->slug }}</span></td>
                        <td>
                            @if ($article->category)
                                <span class="cat">{{ $article->category->name }}</span>
                            @else
                                <span class="cat cat-empty">Sin categoría</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $statusClass[$article->status] ?? 'b-arch' }}">
                                <span class="dot"></span>{{ $statusLabels[$article->status] ?? $article->status }}
                            </span>
                        </td>
                        @php
                            // Artboard format: "05 ene 2026, 09:12". Carbon's Spanish
                            // short month carries a trailing period ("ene.") that the
                            // design does not print, so it is dropped here.
                            $when = $article->published_at?->locale('es')->translatedFormat('d M Y, H:i');
                        @endphp
                        <td class="when">{{ $when ? \str_replace('.', '', $when) : '—' }}</td>
                        <td class="rowact">
                            @if (\in_array($article->id, $editableIds, true))
                                <a href="{{ route('admin.articles.edit', $article) }}">Editar</a>
                            @endif
                            @if ($article->status === 'published' && $article->published_at !== null && $article->published_at->lte(now()))
                                <a href="{{ route('noticias.show', $article->slug) }}" target="_blank" rel="noopener">Ver</a>
                            @else
                                <span class="pending">No visible</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">
                            <strong>No se encontraron artículos</strong>
                            @if ($search !== '' || $status !== null)
                                Probá con otro término o <a href="{{ route('admin.articles.index') }}">quitá los filtros</a>.
                            @else
                                Todavía no se cargó ninguna noticia. Usá el formulario de abajo para publicar la primera.
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>

            @if ($articles->hasPages())
                @php
                    $page = $articles->currentPage();
                    $last = $articles->lastPage();
                    $from = max(1, $page - 1);
                    $to   = min($last, $page + 1);
                @endphp

                <nav class="pager" aria-label="Paginación">
                    <span class="info">Mostrando {{ $articles->firstItem() }}–{{ $articles->lastItem() }} de {{ $articles->total() }}</span>

                    @if ($page > 1)
                        <a href="{{ $articles->url($page - 1) }}" rel="prev" aria-label="Página anterior">‹</a>
                    @else
                        <span class="disabled" aria-disabled="true">‹</span>
                    @endif

                    @if ($from > 1)
                        <a href="{{ $articles->url(1) }}">1</a>
                        @if ($from > 2)<span class="gap" aria-hidden="true">…</span>@endif
                    @endif

                    @for ($i = $from; $i <= $to; $i++)
                        @if ($i === $page)
                            <span class="current" aria-current="page">{{ $i }}</span>
                        @else
                            <a href="{{ $articles->url($i) }}">{{ $i }}</a>
                        @endif
                    @endfor

                    @if ($to < $last)
                        @if ($to < $last - 1)<span class="gap" aria-hidden="true">…</span>@endif
                        <a href="{{ $articles->url($last) }}">{{ $last }}</a>
                    @endif

                    @if ($page < $last)
                        <a href="{{ $articles->url($page + 1) }}" rel="next" aria-label="Página siguiente">›</a>
                    @else
                        <span class="disabled" aria-disabled="true">›</span>
                    @endif
                </nav>
            @endif
        </div>

        <section class="panel" aria-labelledby="new-article">
            <div class="panel-head">
                <h2 id="new-article">Nuevo artículo</h2>
                <span class="hint">El slug debe ser único</span>
            </div>

            <form id="composer-form" class="panel-body" method="POST" action="{{ route('admin.articles.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="full">
                    <label for="title">Título</label>
                    <input id="title" name="title" type="text" maxlength="200" required value="{{ old('title') }}" placeholder="Calendario de vencimientos de febrero 2026">
                </div>

                <div class="full">
                    <label for="slug">Slug (URL)</label>
                    <input id="slug" name="slug" type="text" maxlength="200" required value="{{ old('slug') }}" placeholder="calendario-vencimientos-febrero-2026">
                    <p class="help">Solo minúsculas, números y guiones. No se edita después de publicar.</p>
                </div>

                <div class="full">
                    <label for="excerpt">Resumen</label>
                    <textarea id="excerpt" name="excerpt" rows="2" maxlength="500" placeholder="Una o dos frases que resuman la noticia (máx. 500).">{{ old('excerpt') }}</textarea>
                </div>

                <div class="full">
                    <label for="content">Contenido</label>
                    <textarea id="content" name="content" rows="7" required placeholder="Cuerpo de la noticia. Párrafos separados por una línea en blanco.">{{ old('content') }}</textarea>
                </div>

                <div class="full">
                    <label for="image">Imagen destacada</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                    <p class="help">Opcional. JPG, PNG o WebP de hasta 5 MB; se convierte a WebP. En la tarjeta y en la nota se recorta a 16:9. Sin imagen, la tarjeta usa la figura decorativa.</p>
                </div>

                <div>
                    <label for="category_id">Categoría</label>
                    <select id="category_id" name="category_id">
                        <option value="">Sin categoría</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="article-status">Estado</label>
                    <select id="article-status" name="status">
                        @foreach ($statusLabels as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', 'draft') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="help">«Publicado» fija la fecha de hoy si no se indica otra.</p>
                </div>
            </form>

            <div class="panel-foot">
                <span class="note">Se guarda en la base de datos del portal.</span>
                <a class="btn" href="{{ route('admin.articles.index') }}">Limpiar</a>
                <button class="btn btn-primary" type="submit" form="composer-form">Crear artículo</button>
            </div>
        </section>
    </div>
</div>

{{--
    Machine readable copy of the current page for the admin client (HTMX/Alpine
    filters and inline editing).

    JSON_HEX_APOS is deliberately NOT part of the encoding flags: this payload is
    data, not markup, and apostrophes must survive verbatim (an article titled
    `Test' OR '1'='1` has to round-trip unchanged). Breaking out of a
    `<script type="application/json">` element requires `<` (JSON_HEX_TAG) and an
    attribute context requires `"` (JSON_HEX_QUOT), so both stay escaped.
--}}
<script type="application/json" id="articles-index-data">
    @json($articlesPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT)
</script>
</body>
</html>
