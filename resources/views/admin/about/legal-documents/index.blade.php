<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Normativa &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Normativa</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    <nav aria-label="Módulos de administración">
        <ul>
            <li><a href="{{ route('admin.articles.index') }}">Artículos</a></li>
            <li><a href="{{ route('admin.banners.index') }}">Publicidad</a></li>
            <li><a href="{{ route('admin.org-units.index') }}">Organigrama</a></li>
            <li><a href="{{ route('admin.about-pages.index') }}">Quiénes Somos</a></li>
            <li><a href="{{ route('admin.legal-documents.index') }}" aria-current="page">Normativa</a></li>
            <li><a href="{{ route('admin.transparency-items.index') }}">Transparencia</a></li>
            <li><a href="{{ route('normativa.public') }}">Ver versión pública</a></li>
        </ul>
    </nav>

    <p><a href="{{ route('admin.legal-documents.create') }}">Nuevo documento normativo</a></p>

    <table>
        <caption>Documentos normativos ({{ $documents->count() }} resultados)</caption>
        <thead>
        <tr>
            <th scope="col">Título</th>
            <th scope="col">Tipo</th>
            <th scope="col">Archivo</th>
            <th scope="col">Estado</th>
            <th scope="col">Fecha de publicación</th>
            <th scope="col">Acciones</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($documents as $document)
            <tr>
                <td>{{ $document->title }}</td>
                <td>{{ \App\Models\LegalDocument::TYPE_LABELS[$document->document_type] ?? $document->document_type }}</td>
                <td>{{ $document->fileTypeLabel() }}</td>
                <td>
                    <x-status-badge :variant="$document->published ? 'success' : 'neutral'">
                        {{ $document->published ? 'Publicado' : 'Borrador' }}
                    </x-status-badge>
                </td>
                <td>{{ $document->published_at?->format('d/m/Y') ?? 'sin fecha' }}</td>
                <td>
                    <a href="{{ route('admin.legal-documents.edit', $document) }}">Editar <span class="sr-only">{{ $document->title }}</span></a>

                    <form method="POST" action="{{ route('admin.legal-documents.destroy', $document) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Eliminar <span class="sr-only">{{ $document->title }}</span></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">Todavía no hay documentos normativos registrados.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</main>
</body>
</html>
