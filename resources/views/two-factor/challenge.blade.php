<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verificación 2FA &middot; SAT Ica</title>
</head>
<body>
<main>
    <h1>Verificación de dos factores</h1>

    <p>Ingrese el código de 6 dígitos de su aplicación autenticadora.</p>

    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf

        <label for="code">Código de 6 dígitos</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code">

        @error('code')
            <p role="alert">{{ $message }}</p>
        @enderror

        <button type="submit">Verificar</button>
    </form>

    @if ($recoveryCodesAvailable)
        <h2>Código de recuperación</h2>

        <p>Si perdió su dispositivo, use uno de sus códigos de recuperación. Cada código se invalida al usarse.</p>

        <form method="POST" action="{{ route('two-factor.verify') }}">
            @csrf

            <label for="recovery_code">Código de recuperación</label>
            <input id="recovery_code" name="recovery_code" type="text" autocomplete="off">

            @error('code')
                <p role="alert">{{ $message }}</p>
            @enderror

            <button type="submit">Usar código de recuperación</button>
        </form>
    @endif
</main>
</body>
</html>
