<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar banner &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Editar banner</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @include('admin.banners._form', [
        'banner' => $banner,
        'action' => route('admin.banners.update', $banner),
        'method' => 'PUT',
        'submitLabel' => 'Guardar cambios',
    ])
</main>
</body>
</html>
