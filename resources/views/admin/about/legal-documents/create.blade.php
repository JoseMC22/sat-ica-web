<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nuevo documento normativo &middot; Administración SAT Ica</title>
</head>
<body>
<main>
    <h1>Nuevo documento normativo</h1>

    @include('admin.about.legal-documents._form', [
        'document' => null,
        'types' => $types,
        'action' => route('admin.legal-documents.store'),
        'method' => 'POST',
        'submitLabel' => 'Crear documento',
    ])
</main>
</body>
</html>
