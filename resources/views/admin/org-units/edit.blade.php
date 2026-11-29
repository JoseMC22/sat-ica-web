<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar unidad orgánica &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Editar unidad orgánica</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @include('admin.org-units._form', [
        'unit' => $unit,
        'parents' => $parents,
        'action' => route('admin.org-units.update', $unit),
        'method' => 'PUT',
        'submitLabel' => 'Guardar cambios',
    ])
</main>
</body>
</html>
