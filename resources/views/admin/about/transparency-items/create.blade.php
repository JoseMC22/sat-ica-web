<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nuevo documento de transparencia &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Nuevo documento de transparencia</h1>

    @include('admin.about.transparency-items._form', [
        'item' => null,
        'action' => route('admin.transparency-items.store'),
        'method' => 'POST',
        'submitLabel' => 'Crear documento',
    ])
</main>
</body>
</html>
