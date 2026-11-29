<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar documento de transparencia &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Editar documento de transparencia</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @include('admin.about.transparency-items._form', [
        'item' => $item,
        'action' => route('admin.transparency-items.update', $item),
        'method' => 'PUT',
        'submitLabel' => 'Guardar cambios',
    ])
</main>
</body>
</html>
