{{--
    Panel shell of the press area: document head, panel stylesheet, topbar with
    the module bar and the page container.

    Props: `title` (browser title, plain text) and `current` (the route name of
    the module being used, so the bar can mark it for assistive tech). The slot
    is the page body, which starts with a `.page-head`.

    The module bar lives here so every screen of the area lists exactly the same
    modules: Noticias, Banners y Organigrama.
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

    // Module bar of the press area: every entry is a real route.
    $modules = [
        ['label' => 'Noticias',    'route' => 'admin.articles.index'],
        ['label' => 'Banners',     'route' => 'admin.banners.index'],
        ['label' => 'Organigrama', 'route' => 'admin.org-units.index'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} &middot; Administración SAT Ica</title>

    @vite(['resources/css/app.css'])
</head>
<body class="satica-admin">
<header class="topbar">
    <div class="topbar-in">
        <img src="{{ asset('sat_logo.jpeg') }}" alt="Logotipo del SAT Ica" width="34" height="34">
        <div>
            <div class="brandname">SAT Ica</div>
            <div class="brandsub">Administración de contenido</div>
        </div>

        <nav class="topnav" aria-label="Módulos del área de prensa">
            @foreach ($modules as $module)
                <a href="{{ route($module['route']) }}" @if ($module['route'] === $current) aria-current="page" @endif>{{ $module['label'] }}</a>
            @endforeach
        </nav>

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
