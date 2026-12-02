{{-- Shell for the panel sign-in (design/sat-ica-admin-signin/01-frontis-wall.html).
     The artboard markup lives in admin/signin-page.blade.php: it must render
     INSIDE the Livewire component ({{ $slot }}) or wire:submit never binds. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Acceso administrativo · SAT Ica</title>

    @php
        $cspNonce = request()->attributes->get('csp_nonce');
    @endphp

    @if (is_string($cspNonce) && $cspNonce !== '')
        @php
            \Illuminate\Support\Facades\Vite::useCspNonce($cspNonce);
        @endphp
    @endif

    {{-- Compiled project stylesheet (nonce-bound under CSP) --}}
    @vite(['resources/css/app.css'])

    {{-- Livewire styles; the 2FA challenge state pushes Filament's own styles --}}
    @livewireStyles
    @stack('styles')
</head>
<body class="satica-signin-body">
    {{ $slot }}

    @livewireScripts
</body>
</html>
