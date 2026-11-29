<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transparencia &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Transparencia</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    <nav aria-label="Módulos de administración">
        <ul>
            <li><a href="{{ route('admin.articles.index') }}">Artículos</a></li>
            <li><a href="{{ route('admin.banners.index') }}">Publicidad</a></li>
            <li><a href="{{ route('admin.org-units.index') }}">Organigrama</a></li>
            <li><a href="{{ route('admin.about-pages.index') }}">Quiénes Somos</a></li>
            <li><a href="{{ route('admin.legal-documents.index') }}">Normativa</a></li>
            <li><a href="{{ route('admin.transparency-items.index') }}" aria-current="page">Transparencia</a></li>
            <li><a href="{{ route('transparencia.public') }}">Ver versión pública</a></li>
        </ul>
    </nav>

    <p><a href="{{ route('admin.transparency-items.create') }}">Nuevo documento de transparencia</a></p>

    <p>
        El bloque institucional que encabeza el portal público se edita en
        <a href="{{ route('admin.about-pages.index') }}">Quiénes Somos</a>, en la página con clave
        <code>transparencia</code>.
    </p>

    <table>
        <caption>Documentos de transparencia ({{ $items->count() }} resultados)</caption>
        <thead>
        <tr>
            <th scope="col">Título</th>
            <th scope="col">Archivo</th>
            <th scope="col">Estado</th>
            <th scope="col">Fecha de publicación</th>
            <th scope="col">Acciones</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($items as $item)
            <tr>
                <td>{{ $item->title }}</td>
                <td>{{ $item->documentTypeLabel() }}</td>
                <td>
                    <x-status-badge :variant="$item->published ? 'success' : 'neutral'">
                        {{ $item->published ? 'Publicado' : 'Borrador' }}
                    </x-status-badge>
                </td>
                <td>{{ $item->published_at?->format('d/m/Y') ?? 'sin fecha' }}</td>
                <td>
                    <a href="{{ route('admin.transparency-items.edit', $item) }}">Editar <span class="sr-only">{{ $item->title }}</span></a>

                    <form method="POST" action="{{ route('admin.transparency-items.destroy', $item) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Eliminar <span class="sr-only">{{ $item->title }}</span></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">Todavía no hay documentos de transparencia registrados.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</main>
</body>
</html>
