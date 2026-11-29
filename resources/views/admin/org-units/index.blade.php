<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Organigrama &middot; Administración SAT Ica</title>
    {{-- Read by the bundled SortableJS listener in resources/js/app.js. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>
<main>
    <h1>Organigrama</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    {{-- Live region updated by the bundled JS after a drag & drop (no inline JS). --}}
    <p role="status" data-org-status></p>

    <nav aria-label="Módulos de administración">
        <ul>
            <li><a href="{{ route('admin.articles.index') }}">Artículos</a></li>
            <li><a href="{{ route('admin.banners.index') }}">Publicidad</a></li>
            <li><a href="{{ route('admin.org-units.index') }}" aria-current="page">Organigrama</a></li>
            <li><a href="{{ route('organigrama.public') }}">Ver versión pública</a></li>
        </ul>
    </nav>

    <p><a href="{{ route('admin.org-units.create') }}">Nueva unidad orgánica</a></p>

    <p>
        Arrastre las unidades dentro de su nivel para cambiar el orden de las dependencias.
        Cada unidad incluye además un formulario «Mover» para reubicarla con el teclado,
        sin necesidad de usar el ratón.
    </p>

    @if ($tree === [])
        <p>Todavía no hay unidades orgánicas registradas.</p>
    @else
        @include('admin.org-units._tree', [
            'nodes' => $tree,
            'parentId' => null,
            'level' => 1,
            'parents' => $parents,
        ])
    @endif
</main>
</body>
</html>
