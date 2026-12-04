<x-admin-shell title="Editar banner" current="admin.banners.index">
    <div class="page-head">
        <h1>Editar banner</h1>
        <div class="spacer"></div>
        <a class="btn" href="{{ route('admin.banners.index') }}">Volver a banners</a>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
    @endif

    <div class="form-card">
        @include('admin.banners._form', [
            'banner' => $banner,
            'action' => route('admin.banners.update', $banner),
            'method' => 'PUT',
            'submitLabel' => 'Guardar cambios',
        ])
    </div>
</x-admin-shell>
