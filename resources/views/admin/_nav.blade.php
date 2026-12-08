{{--
    Module bar of the press area: one source for every screen.

    It used to be copied into five Blade files (the panel shell plus the listing
    screens that still carry their own chrome), so an entry added to one copy —
    the hero editor, for instance — disappeared as soon as the editor opened
    another module. Every screen includes this partial now.

    The home hero is editorial content of the portada, next to the banners of
    the `home-hero` zone, so it belongs to the Banners module: its screen passes
    `admin.banners.index` as the current route and no entry of its own.

    Props: `current` — route name of the module in use, marked for assistive tech.
--}}
@php
    $modules = [
        ['label' => 'Noticias',    'route' => 'admin.articles.index'],
        ['label' => 'Banners',     'route' => 'admin.banners.index'],
        ['label' => 'Organigrama', 'route' => 'admin.org-units.index'],
    ];
@endphp

<nav class="topnav" aria-label="Módulos del área de prensa">
    @foreach ($modules as $module)
        <a href="{{ route($module['route']) }}" @if ($module['route'] === $current) aria-current="page" @endif>{{ $module['label'] }}</a>
    @endforeach
</nav>
