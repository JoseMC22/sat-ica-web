<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar página institucional &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Editar página institucional</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @include('admin.about.pages._form', [
        'page' => $page,
        'action' => route('admin.about-pages.update', $page),
        'method' => 'PUT',
        'submitLabel' => 'Guardar cambios',
    ])
</main>
</body>
</html>
