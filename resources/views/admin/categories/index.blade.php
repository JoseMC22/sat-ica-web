{{-- Administración · Categorías de Noticias (S3).
     Las categorías son una herramienta del módulo de Noticias, no un módulo del
     área de prensa: la barra de módulos no tiene entrada propia y se llega
     desde la bandeja de artículos, como el banner principal desde Banners.
     El conteo de noticias viene calculado del controller (withCount) y la vista
     sólo lo muestra. --}}
<x-admin-shell title="Categorías" current="admin.articles.index">
    <div class="page-head">
        <h1>Categorías</h1>
        <p class="counts">
            <b>{{ $categories->count() }}</b> {{ $categories->count() === 1 ? 'categoría' : 'categorías' }} ·
            <b>{{ $categories->sum('articles_count') }}</b> {{ $categories->sum('articles_count') === 1 ? 'noticia asignada' : 'noticias asignadas' }}
        </p>
        <div class="spacer"></div>
        <a class="btn" href="{{ route('admin.articles.index') }}">Volver a Noticias</a>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="alert" role="alert">{{ session('error') }}</p>
    @endif

    @if ($errors->any())
        <div class="alert" role="alert">
            <strong>No se pudo guardar la categoría.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="layout">
        <div class="card-table">
            <table>
                <caption>
                    Categorías ({{ $categories->count() }}
                    {{ $categories->count() === 1 ? 'categoría' : 'categorías' }})
                </caption>
                <thead>
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col">Slug</th>
                    <th scope="col">Noticias</th>
                    <th scope="col">Acciones</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td class="t-title">
                            {{ $category->name }}
                            @if (filled($category->description))
                                <small>{{ \Illuminate\Support\Str::limit($category->description, 90) }}</small>
                            @endif
                        </td>
                        <td><span class="slug">{{ $category->slug }}</span></td>
                        <td class="when">
                            @if ($category->articles_count > 0)
                                {{ $category->articles_count }} {{ $category->articles_count === 1 ? 'noticia' : 'noticias' }}
                            @else
                                Sin noticias
                            @endif
                        </td>
                        <td class="rowact">
                            <a href="{{ route('admin.categories.edit', $category) }}">Editar<span class="sr-only"> {{ $category->name }}</span></a>

                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="logout-form">
                                @csrf
                                @method('DELETE')
                                <button class="linklike" type="submit">Eliminar<span class="sr-only"> {{ $category->name }}</span></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty">
                            <strong>Todavía no hay categorías</strong>
                            Usá el formulario de al lado para crear la primera. Las noticias sin categoría
                            aparecen como «Sin categoría» en la bandeja.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <section class="panel" aria-labelledby="new-category">
            <div class="panel-head">
                <h2 id="new-category">Nueva categoría</h2>
                <span class="hint">El slug debe ser único</span>
            </div>

            <div class="panel-body">
                <div class="full">
                    @include('admin.categories._form', [
                        'category' => null,
                        'action' => route('admin.categories.store'),
                        'method' => 'POST',
                        'submitLabel' => 'Crear categoría',
                    ])
                </div>
            </div>
        </section>
    </div>
</x-admin-shell>
