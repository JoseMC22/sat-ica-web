<x-admin-shell title="Nuevo banner" current="admin.banners.index">
    <div class="page-head">
        <h1>Nuevo banner</h1>
        <div class="spacer"></div>
        <a class="btn" href="{{ route('admin.banners.index') }}">Volver a banners</a>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
    @endif

    <div class="form-card">
        @include('admin.banners._form', [
            'banner' => null,
            'action' => route('admin.banners.store'),
            'method' => 'POST',
            'submitLabel' => 'Crear banner',
        ])
    </div>
</x-admin-shell>
