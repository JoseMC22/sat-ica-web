<x-admin-shell title="Nueva unidad orgánica" current="admin.org-units.index">
    <div class="page-head">
        <h1>Nueva unidad orgánica</h1>
        <div class="spacer"></div>
        <a class="btn" href="{{ route('admin.org-units.index') }}">Volver al organigrama</a>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
    @endif

    <div class="form-card">
        @include('admin.org-units._form', [
            'unit' => null,
            'parents' => $parents,
            'action' => route('admin.org-units.store'),
            'method' => 'POST',
            'submitLabel' => 'Crear unidad',
        ])
    </div>
</x-admin-shell>
