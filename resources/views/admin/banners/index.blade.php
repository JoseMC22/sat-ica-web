<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Publicidad &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Publicidad</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    <p><a href="{{ route('admin.banners.create') }}">Nuevo banner</a></p>

    {{-- Listing filters: bound parameters only, the whitelist lives server side. --}}
    <form method="GET" action="{{ route('admin.banners.index') }}" role="search">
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

        <label for="per_page">Resultados por página</label>
        <input id="per_page" name="per_page" type="number" min="1" max="100" value="{{ $banners->perPage() }}">

        <button type="submit">Buscar</button>
    </form>

    <table>
        <caption>Banners ({{ $banners->total() }} resultados)</caption>
        <thead>
        <tr>
            <th scope="col">Título</th>
            <th scope="col">Zona</th>
            <th scope="col">Estado</th>
            <th scope="col">Peso</th>
            <th scope="col">Vigencia</th>
            <th scope="col">Impresiones</th>
            <th scope="col">Clics</th>
            <th scope="col">Acciones</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($banners as $banner)
            <tr>
                <td>{{ $banner->title }}</td>
                <td>{{ $banner->zone?->name ?? '—' }}</td>
                <td><x-status-badge :variant="$banner->status === 'published' ? 'success' : 'neutral'">{{ $banner->status }}</x-status-badge></td>
                <td>{{ $banner->weight }}</td>
                <td>
                    {{ $banner->starts_at?->format('Y-m-d H:i') ?? 'sin inicio' }}
                    &ndash;
                    {{ $banner->ends_at?->format('Y-m-d H:i') ?? 'sin fin' }}
                </td>
                {{-- Aggregate counters only: no visitor is identifiable from them. --}}
                <td>{{ $banner->impressions }}</td>
                <td>{{ $banner->clicks }}</td>
                <td>
                    <a href="{{ route('admin.banners.edit', $banner) }}">Editar <span class="sr-only">{{ $banner->title }}</span></a>

                    <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Eliminar <span class="sr-only">{{ $banner->title }}</span></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">No se encontraron banners.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    @if ($banners->hasPages())
        <nav aria-label="Paginación">
            {{ $banners->links() }}
        </nav>
    @endif
</main>
</body>
</html>
