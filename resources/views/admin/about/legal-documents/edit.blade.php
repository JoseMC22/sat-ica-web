<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar documento normativo &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Editar documento normativo</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @include('admin.about.legal-documents._form', [
        'document' => $document,
        'types' => $types,
        'action' => route('admin.legal-documents.update', $document),
        'method' => 'PUT',
        'submitLabel' => 'Guardar cambios',
    ])
</main>
</body>
</html>
