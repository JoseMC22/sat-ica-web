{{-- Administración · Editar categoría (S3).
     Misma pantalla de formulario que el resto del panel (`form-card`) y el
     mismo partial que usa el alta desde la lista, para que los campos, las
     ayudas y los errores sean idénticos en las dos pantallas.
     `$slugLocked` llega del controller (CategoryController::slugIsLocked): con
     noticias asignadas el slug se muestra deshabilitado, igual que el slug de
     una noticia publicada en el editor de noticias. --}}
<x-admin-shell title="Editar categoría" current="admin.articles.index">
    <div class="page-head">
        <h1>Editar categoría</h1>
        <p class="counts">
            <b>{{ $category->articles()->count() }}</b>
            {{ $category->articles()->count() === 1 ? 'noticia la usa' : 'noticias la usan' }}
            @if ($slugLocked)
                · el slug queda fijo
            @endif
        </p>
        <div class="spacer"></div>
        <a class="btn" href="{{ route('admin.categories.index') }}">Volver a categorías</a>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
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

    <div class="form-card">
        @include('admin.categories._form', [
            'category' => $category,
            'slugLocked' => $slugLocked,
            'action' => route('admin.categories.update', $category),
            'method' => 'PUT',
            'submitLabel' => 'Guardar cambios',
        ])
    </div>
</x-admin-shell>
