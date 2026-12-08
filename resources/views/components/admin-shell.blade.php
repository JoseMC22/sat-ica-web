{{--
    Panel shell of the press area: document head, panel stylesheet, topbar with
    the module bar and the page container.

    Props: `title` (browser title, plain text) and `current` (the route name of
    the module being used, so the bar can mark it for assistive tech). The slot
    is the page body, which starts with a `.page-head`.

    The module bar lives here so every screen of the area lists exactly the same
    modules: Noticias, Banners, Banner principal y Organigrama.
--}}
@props([
    'title',
    'current',
])

@php
    $cspNonce = request()->attributes->get('csp_nonce');

    if (is_string($cspNonce) && $cspNonce !== '') {
        \Illuminate\Support\Facades\Vite::useCspNonce($cspNonce);
    }

    // Route of the module in use; the bar itself lives in admin/_nav.blade.php
    // so every screen of the area lists the same modules.
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} &middot; Administración SAT Ica</title>

    {{-- The stylesheet of the panel and the entry point that reviews the chosen
         photograph before the form is sent (resources/js/app.js). --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="satica-admin">
<header class="topbar">
    <div class="topbar-in">
        <img src="{{ asset('sat_logo.jpeg') }}" alt="Logotipo del SAT Ica" width="34" height="34">
        <div>
            <div class="brandname">SAT Ica</div>
            <div class="brandsub">Administración de contenido</div>
        </div>

        @include('admin._nav', ['current' => $current])

        <div class="topright">
            <span class="user">
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'P', 0, 2)) }}</span>
                {{ auth()->user()->name }}
            </span>
            <form method="POST" action="{{ route('filament.admin.auth.logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="linklike">Salir</button>
            </form>
        </div>
    </div>
</header>

<div class="page">
    {{ $slot }}
</div>
</body>
</html>
