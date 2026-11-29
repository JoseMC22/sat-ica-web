<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Configurar 2FA &middot; SAT Ica</title>
</head>
<body>
<main>
    <h1>Configurar autenticación de dos factores</h1>

    <p>
        Escanee el código con su aplicación autenticadora (Google Authenticator, Authy, 1Password)
        o ingrese la clave manual. Después, confirme el código de 6 dígitos para activar 2FA.
    </p>

    {{--
        The otpauth payload is rendered server-side as text: no third party QR
        service and no inline script, so the strict CSP (nonce based) holds.
    --}}
    <div class="qr-code" role="img" aria-label="Código QR para configurar 2FA">
        <code>{{ $qrCodeUrl }}</code>
    </div>

    <p>Clave manual: <code class="two-factor-secret">{{ $secret }}</code></p>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('two-factor.enable') }}">
        @csrf

        <label for="code">Código de 6 dígitos</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required>

        @error('code')
            <p role="alert">{{ $message }}</p>
        @enderror

        <button type="submit">Activar 2FA</button>
    </form>
</main>
</body>
</html>
