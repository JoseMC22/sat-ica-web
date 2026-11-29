<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nuevo banner &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Nuevo banner</h1>

    @include('admin.banners._form', [
        'banner' => null,
        'action' => route('admin.banners.store'),
        'method' => 'POST',
        'submitLabel' => 'Crear banner',
    ])
</main>
</body>
</html>
