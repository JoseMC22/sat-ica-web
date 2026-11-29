<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Artículos &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Artículos y noticias</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    {{-- Listing filters: bound parameters only, the whitelist lives server side. --}}
    <form method="GET" action="{{ route('admin.articles.index') }}" role="search">
        <label for="search">Buscar</label>
        <input id="search" name="search" type="search" value="{{ $search }}">

        <label for="sort">Ordenar por</label>
        <select id="sort" name="sort">
            @foreach ($sortable as $column)
                <option value="{{ $column }}" @selected($sort === $column)>{{ $column }}</option>
            @endforeach
        </select>

        <label for="direction">Dirección</label>
        <select id="direction" name="direction">
            <option value="DESC" @selected($direction === 'DESC')>Descendente</option>
            <option value="ASC" @selected($direction === 'ASC')>Ascendente</option>
        </select>

        <button type="submit">Buscar</button>
    </form>

    <table>
        <caption>Artículos ({{ $articles->total() }} resultados)</caption>
        <thead>
        <tr>
            <th scope="col">Título</th>
            <th scope="col">Slug</th>
            <th scope="col">Categoría</th>
            <th scope="col">Estado</th>
            <th scope="col">Publicado</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($articles as $article)
            <tr>
                <td>{{ $article->title }}</td>
                <td>{{ $article->slug }}</td>
                <td>{{ $article->category?->name ?? '—' }}</td>
                <td>{{ $article->status }}</td>
                <td>{{ $article->published_at?->format('Y-m-d H:i') ?? '—' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5">No se encontraron artículos.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    @if ($articles->hasPages())
        <nav aria-label="Paginación">
            {{ $articles->links() }}
        </nav>
    @endif

    <section aria-labelledby="new-article">
        <h2 id="new-article">Nuevo artículo</h2>

        <form method="POST" action="{{ route('admin.articles.store') }}">
            @csrf

            <label for="title">Título</label>
            <input id="title" name="title" type="text" maxlength="200" required>

            <label for="slug">Slug</label>
            <input id="slug" name="slug" type="text" maxlength="200" required>

            <label for="excerpt">Resumen</label>
            <textarea id="excerpt" name="excerpt" maxlength="500"></textarea>

            <label for="content">Contenido</label>
            <textarea id="content" name="content" required></textarea>

            <label for="category_id">Categoría (ID)</label>
            <input id="category_id" name="category_id" type="number" min="1">

            <label for="status">Estado</label>
            <select id="status" name="status">
                <option value="draft">Borrador</option>
                <option value="published">Publicado</option>
                <option value="archived">Archivado</option>
            </select>

            <button type="submit">Crear artículo</button>
        </form>
    </section>
</main>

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
