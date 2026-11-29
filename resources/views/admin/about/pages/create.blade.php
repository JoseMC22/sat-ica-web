<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nueva página institucional &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Nueva página institucional</h1>

    @include('admin.about.pages._form', [
        'page' => null,
        'action' => route('admin.about-pages.store'),
        'method' => 'POST',
        'submitLabel' => 'Crear página',
    ])
</main>
</body>
</html>
