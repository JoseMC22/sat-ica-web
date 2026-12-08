<x-admin-shell title="Banner principal" current="admin.banners.index">
    <div class="page-head">
        <h1>Banner principal</h1>
        <div class="spacer"></div>
        <a class="btn" href="{{ route('admin.banners.index') }}">Volver a banners</a>
        <a class="btn" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">Ver la portada</a>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
    @endif

    <div class="form-card">
        @include('admin.hero._form', [
            'hero' => $hero,
            'action' => route('admin.hero.update'),
            'method' => 'PUT',
            'submitLabel' => 'Guardar cambios',
        ])
    </div>
</x-admin-shell>
