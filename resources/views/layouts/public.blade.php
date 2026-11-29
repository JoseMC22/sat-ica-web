@php
    /*
    |--------------------------------------------------------------------------
    | Public institutional layout (T4 / S5)
    |--------------------------------------------------------------------------
    |
    | CSP contract: App\Http\Middleware\ContentSecurityPolicy stores the per
    | response nonce in the `csp_nonce` request attribute and emits
    | `script-src 'self' 'nonce-<nonce>' 'strict-dynamic'` plus
    | `style-src 'self' 'nonce-<nonce>'`. This layout is the only consumer: it
    | hands that value to Vite (so every built asset tag is nonce bound) and
    | publishes it in `<meta name="csp-nonce">` for the bundled htmx runtime.
    |
    | Zero inline JavaScript and zero inline <style> leaves this document by
    | design; behaviour lives in resources/js/app.js.
    |
    */
    $cspNonce = request()->attributes->get('csp_nonce');

    if (is_string($cspNonce) && $cspNonce !== '') {
        Illuminate\Support\Facades\Vite::useCspNonce($cspNonce);
    }

    $siteName = 'SAT Ica';
    $siteLegalName = 'Superintendencia de Administración Tributaria de Ica';
    $homeUrl = route('home');

    // `route` is optional: anchored placeholders have no route name yet, so only
    // real pages receive aria-current="page". The institutional pages of T8 are
    // real routes; the remaining anchors still point at the home sections.
    $navigation = [
        ['label' => 'Inicio', 'url' => $homeUrl, 'route' => 'home'],
        ['label' => 'Quiénes Somos', 'url' => route('about.public'), 'route' => 'about.public'],
        ['label' => 'Noticias', 'url' => $homeUrl.'#noticias'],
        ['label' => 'Artículos', 'url' => $homeUrl.'#articulos'],
        ['label' => 'Organigrama', 'url' => route('organigrama.public'), 'route' => 'organigrama.public'],
        ['label' => 'Normativa', 'url' => route('normativa.public'), 'route' => 'normativa.public'],
        ['label' => 'Transparencia', 'url' => route('transparencia.public'), 'route' => 'transparencia.public'],
        ['label' => 'Contacto', 'url' => $homeUrl.'#contacto'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@hasSection('title')@yield('title') · {{ $siteName }}@else{{ $siteName }} — {{ $siteLegalName }}@endif</title>
    <meta name="description" content="@yield('description', 'Sitio web institucional de la '.$siteLegalName.': artículos, noticias, publicidad, organigrama y transparencia.')">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Vite/htmx read both values at runtime; neither grants new privileges. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ $cspNonce }}">
    <meta name="theme-color" content="#3d5a8f">

    {{-- Favicon hook: any page may override it with @section('favicon', …). --}}
    <link rel="icon" href="@yield('favicon', asset('favicon.ico'))" sizes="any">

    @stack('head')

    {{-- Self-hosted font faces; the generated <style> inherits the same nonce. --}}
    @fonts

    {{-- Built assets only: no inline script/style is emitted by @vite. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-fluid-base text-ink-800 antialiased">
    <a href="#contenido-principal" class="skip-link">Saltar al contenido principal</a>

    <header class="sticky top-0 z-40 border-b border-ink-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-4 px-gutter py-4 lg:px-8"
             x-data="{ open: false }">
            <a href="{{ $homeUrl }}"
               class="flex items-center gap-3 rounded-lg">
                <span class="flex size-10 items-center justify-center rounded-lg bg-brand-700 text-fluid-sm font-bold tracking-wide text-white"
                      aria-hidden="true">SAT</span>
                <span class="flex flex-col">
                    <span class="text-fluid-lead font-bold leading-tight text-ink-900">{{ $siteName }}</span>
                    <span class="hidden text-fluid-sm text-ink-600 sm:block">{{ $siteLegalName }}</span>
                </span>
            </a>

            <button type="button"
                    class="inline-flex items-center gap-2 rounded-lg border border-ink-300 px-3 py-2 text-fluid-sm font-semibold text-ink-800 hover:bg-ink-100 lg:hidden"
                    x-on:click="open = !open"
                    x-bind:aria-expanded="open"
                    aria-expanded="false"
                    aria-controls="navegacion-principal">
                Menú
                <svg class="size-2" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
                    <path d="M2 4h12M2 8h12M2 12h12" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </button>

            {{--
                Progressive enhancement: without JavaScript the bound `hidden`
                class never applies, so the navigation stays visible. With
                JavaScript, Alpine collapses it below `lg` and keeps the
                aria-expanded state on the toggle in sync.
            --}}
            <nav id="navegacion-principal"
                 aria-label="Navegación principal"
                 class="order-last w-full lg:order-none lg:w-auto lg:flex lg:items-center"
                 x-bind:class="{ 'hidden': !open }">
                <ul class="flex flex-col gap-1 lg:flex-row lg:items-center lg:gap-1">
                    @foreach ($navigation as $item)
                        @php($isCurrent = isset($item['route']) && request()->routeIs($item['route']))
                        <li>
                            <a href="{{ $item['url'] }}"
                               @if ($isCurrent) aria-current="page" @endif
                               @class([
                                   'inline-flex w-full items-center rounded-lg px-3 py-2 text-fluid-sm font-semibold transition-colors lg:w-auto',
                                   'bg-brand-50 text-brand-800 ring-1 ring-brand-200' => $isCurrent,
                                   'text-ink-700 hover:bg-ink-100 hover:text-brand-800' => ! $isCurrent,
                               ])>{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </header>

    <main id="contenido-principal" tabindex="-1" class="focus-visible:outline-0">
        @yield('content')
    </main>

    <footer class="mt-16 border-t border-ink-200 bg-ink-50">
        <div class="mx-auto grid w-full max-w-6xl gap-8 px-gutter py-12 md:grid-cols-3 lg:px-8">
            <div class="space-y-3">
                <h2 class="text-fluid-lead font-bold text-ink-900">{{ $siteName }}</h2>
                <p class="text-fluid-sm text-ink-700">{{ $siteLegalName }}</p>
                <p class="text-fluid-sm text-ink-700">Ica, Perú</p>
            </div>

            <nav aria-label="Enlaces institucionales" class="space-y-3">
                <h2 class="text-fluid-sm font-semibold uppercase tracking-widest text-ink-600">Institucional</h2>
                <ul class="space-y-2">
                    @foreach ($navigation as $item)
                        <li>
                            <a href="{{ $item['url'] }}"
                               class="inline-flex rounded text-fluid-sm font-medium text-brand-800 underline-offset-4 hover:underline">{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="space-y-3">
                <h2 class="text-fluid-sm font-semibold uppercase tracking-widest text-ink-600">Transparencia y acceso</h2>
                <ul class="space-y-2">
                    <li>
                        <a href="{{ route('transparencia.public') }}"
                           class="inline-flex rounded text-fluid-sm font-medium text-brand-800 underline-offset-4 hover:underline">Portal de transparencia</a>
                    </li>
                    <li>
                        <a href="{{ route('normativa.public') }}"
                           class="inline-flex rounded text-fluid-sm font-medium text-brand-800 underline-offset-4 hover:underline">Normativa institucional</a>
                    </li>
                    <li>
                        <a href="{{ route('login') }}"
                           class="inline-flex rounded text-fluid-sm font-medium text-brand-800 underline-offset-4 hover:underline">Acceso administrativo</a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="border-t border-ink-200">
            <p class="mx-auto w-full max-w-6xl px-gutter py-6 text-fluid-sm text-ink-600 lg:px-8">
                © {{ date('Y') }} {{ $siteLegalName }}. Todos los derechos reservados.
            </p>
        </div>
    </footer>
</body>
</html>
