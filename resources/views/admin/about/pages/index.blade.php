<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quiénes Somos &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Quiénes Somos</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    <nav aria-label="Módulos de administración">
        <ul>
            <li><a href="{{ route('admin.articles.index') }}">Artículos</a></li>
            <li><a href="{{ route('admin.banners.index') }}">Publicidad</a></li>
            <li><a href="{{ route('admin.org-units.index') }}">Organigrama</a></li>
            <li><a href="{{ route('admin.about-pages.index') }}" aria-current="page">Quiénes Somos</a></li>
            <li><a href="{{ route('admin.legal-documents.index') }}">Normativa</a></li>
            <li><a href="{{ route('admin.transparency-items.index') }}">Transparencia</a></li>
            <li><a href="{{ route('about.public') }}">Ver versión pública</a></li>
        </ul>
    </nav>

    <p><a href="{{ route('admin.about-pages.create') }}">Nueva página institucional</a></p>

    <p>
        Las claves <code>mision</code>, <code>vision</code>, <code>valores</code> e <code>historia</code> se publican
        en la página «Quiénes Somos». La clave <code>transparencia</code> es el bloque institucional que encabeza el
        portal de transparencia.
    </p>

    <table>
        <caption>Páginas institucionales ({{ $pages->count() }} resultados)</caption>
        <thead>
        <tr>
            <th scope="col">Clave</th>
            <th scope="col">Título</th>
            <th scope="col">Estado</th>
            <th scope="col">Acciones</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($pages as $page)
            <tr>
                <td>{{ $page->key }}</td>
                <td>{{ $page->title }}</td>
                <td>
                    <x-status-badge :variant="$page->published ? 'success' : 'neutral'">
                        {{ $page->published ? 'Publicada' : 'Borrador' }}
                    </x-status-badge>
                </td>
                <td>
                    <a href="{{ route('admin.about-pages.edit', $page) }}">Editar <span class="sr-only">{{ $page->title }}</span></a>

                    <form method="POST" action="{{ route('admin.about-pages.destroy', $page) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Eliminar <span class="sr-only">{{ $page->title }}</span></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">Todavía no hay páginas institucionales registradas.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</main>
</body>
</html>
