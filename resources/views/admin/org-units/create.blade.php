<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nueva unidad orgánica &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Nueva unidad orgánica</h1>

    @include('admin.org-units._form', [
        'unit' => null,
        'parents' => $parents,
        'action' => route('admin.org-units.store'),
        'method' => 'POST',
        'submitLabel' => 'Crear unidad',
    ])
</main>
</body>
</html>
