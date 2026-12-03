{{-- Administración · Organigrama — implementación del artboard
     design/sat-ica-admin-orgchart/01-arbol-y-ficha.html (dirección A: árbol y ficha).
     El árbol queda a la izquierda (arrastre dentro del nivel + flechas ↑↓ para el
     teclado) y la ficha de la unidad elegida a la derecha; la selección viaja en
     `?unidad=` para poder recargar o compartir la pantalla.
     Todo lo que se muestra viene calculado del controller: la vista no decide
     estados, conteos ni posiciones. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Organigrama &middot; Administración SAT Ica</title>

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
            ['label' => 'Páginas',     'route' => 'admin.about-pages.index'],
        ];

        $current = 'admin.org-units.index';
    @endphp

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
    <div class="page-head">
        <h1>Organigrama</h1>
        <p class="counts">
            <b>{{ $counts['total'] }}</b> {{ $counts['total'] === 1 ? 'unidad' : 'unidades' }} ·
            <b>{{ $counts['published'] }}</b> {{ $counts['published'] === 1 ? 'publicada' : 'publicadas' }} ·
            <b>{{ $counts['draft'] }}</b> en borrador ·
            <b>{{ $counts['hidden'] }}</b> {{ $counts['hidden'] === 1 ? 'publicada oculta' : 'publicadas ocultas' }}
        </p>
        <div class="spacer"></div>
        <a class="btn" href="{{ route('organigrama.public') }}" target="_blank" rel="noopener">Ver organigrama público ↗</a>
        <a class="btn btn-primary" href="{{ route('admin.org-units.create') }}">Nueva unidad</a>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="alert" role="alert">{{ session('error') }}</p>
    @endif

    @if ($errors->any())
        <div class="alert" role="alert">
            <strong>No se pudo mover la unidad.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Only the two bound parameters travel; the whitelist lives server side. --}}
    <form class="filters" method="GET" action="{{ route('admin.org-units.index') }}" role="search" aria-label="Filtros del organigrama">
        <div class="f grow">
            <label for="search">Buscar</label>
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Nombre, cargo, responsable o correo…">
        </div>

        <div class="f">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="todas" @selected($estado === 'todas')>Todas</option>
                <option value="publicadas" @selected($estado === 'publicadas')>Publicadas</option>
                <option value="borrador" @selected($estado === 'borrador')>En borrador</option>
                <option value="ocultas" @selected($estado === 'ocultas')>Publicadas ocultas</option>
            </select>
        </div>

        <button class="btn btn-primary" type="submit">Aplicar</button>

        @if ($filterActive)
            <a class="btn" href="{{ route('admin.org-units.index') }}">Limpiar</a>
        @endif
    </form>

    <div class="org-layout">
        <section class="card org-tree-card" aria-labelledby="arbol-titulo">
            <div class="card-head">
                <h2 id="arbol-titulo">Estructura</h2>
                <span class="hint">Elegí una unidad para ver su ficha y sus acciones</span>
            </div>

            {{-- Live region updated by the bundled SortableJS listener after a drag (no inline JS). --}}
            <p class="sr-only" role="status" data-org-status></p>

            @if ($counts['total'] === 0)
                <div class="empty">
                    <strong>Todavía no hay unidades orgánicas</strong>
                    <p>El organigrama necesita una unidad raíz para empezar a mostrar la estructura en el portal.</p>
                    <a class="btn btn-primary" href="{{ route('admin.org-units.create') }}">Crear la unidad raíz</a>
                </div>
            @elseif ($tree === [])
                <div class="empty">
                    <strong>Ninguna unidad coincide con el filtro</strong>
                    <p>
                        @if ($search !== '')
                            Buscaste «{{ $search }}»@if ($estado !== 'todas'), con el estado «{{ $estado === 'publicadas' ? 'Publicadas' : ($estado === 'borrador' ? 'En borrador' : 'Publicadas ocultas') }}»@endif.
                        @else
                            El estado «{{ $estado === 'publicadas' ? 'Publicadas' : ($estado === 'borrador' ? 'En borrador' : 'Publicadas ocultas') }}» no tiene unidades.
                        @endif
                        <a href="{{ route('admin.org-units.index') }}">Quitar los filtros</a>.
                    </p>
                </div>
            @else
                @include('admin.org-units._tree', [
                    'nodes' => $tree,
                    'parentId' => null,
                    'level' => 1,
                    'selectedId' => $selectedId,
                    'branchHidden' => $branchHidden,
                    'filterActive' => $filterActive,
                    'query' => $query,
                ])
            @endif
        </section>

        @if ($ficha !== null)
            <aside class="card org-ficha" aria-labelledby="ficha-titulo">
                <div class="card-head">
                    <h2 id="ficha-titulo">{{ $ficha['name'] }}</h2>
                    @if (! $ficha['published'])
                        <span class="badge b-draft"><span class="dot"></span>Borrador</span>
                    @elseif ($ficha['hidden'])
                        <span class="badge b-hidden"><span class="dot"></span>Publicada oculta</span>
                    @else
                        <span class="badge b-pub"><span class="dot"></span>Publicada</span>
                    @endif
                </div>

                <div class="card-body">
                    <dl class="org-kv">
                        <dt>Cargo</dt>
                        <dd class="{{ $ficha['head_title'] === null ? 'is-empty' : '' }}">{{ $ficha['head_title'] ?? '—' }}</dd>

                        <dt>Responsable</dt>
                        <dd class="{{ $ficha['head_name'] === null ? 'is-empty' : '' }}">{{ $ficha['head_name'] ?? '—' }}</dd>

                        <dt>Correo</dt>
                        <dd class="{{ $ficha['email'] === null ? 'is-empty' : '' }}">
                            @if ($ficha['email'] !== null)
                                <a href="mailto:{{ $ficha['email'] }}">{{ $ficha['email'] }}</a>
                            @else
                                —
                            @endif
                        </dd>

                        <dt>Teléfono</dt>
                        <dd class="{{ $ficha['phone'] === null ? 'is-empty' : '' }}">
                            @if ($ficha['phone'] !== null)
                                <a href="tel:{{ $ficha['phone_href'] }}">{{ $ficha['phone'] }}</a>
                            @else
                                —
                            @endif
                        </dd>

                        <dt>Posición</dt>
                        <dd>{{ $ficha['position'] }} de {{ $ficha['siblings'] }} en su nivel</dd>

                        <dt>Dependencias</dt>
                        <dd>
                            {{ $ficha['children'] }} {{ $ficha['children'] === 1 ? 'unidad directa' : 'unidades directas' }}
                            @if ($ficha['children'] > 0)
                                · {{ $ficha['children_published'] }} {{ $ficha['children_published'] === 1 ? 'publicada' : 'publicadas' }}
                            @endif
                        </dd>
                    </dl>

                    <div class="org-divider"></div>

                    <dl class="org-kv">
                        <dt>En el portal</dt>
                        <dd>
                            @if ($ficha['public_url'] !== null)
                                <a href="{{ $ficha['public_url'] }}" target="_blank" rel="noopener">/organigrama#org-unit-{{ $ficha['id'] }}</a>
                            @elseif ($ficha['published'])
                                No aparece en el portal: su rama tiene una unidad sin publicar.
                            @else
                                Todavía no se publica, así que no aparece en el portal.
                            @endif
                        </dd>
                    </dl>

                    @if ($ficha['hidden'])
                        <div class="org-warn">
                            <strong>Esta unidad no se ve en el portal</strong>
                            <p>
                                Está publicada, pero el portal oculta toda la rama de una unidad en borrador.
                                @if ($ficha['draft_ancestor'] !== null)
                                    La más cercana es
                                    <a href="{{ route('admin.org-units.edit', $ficha['draft_ancestor']['id']) }}">«{{ $ficha['draft_ancestor']['name'] }}»</a>;
                                    publicala para que «{{ $ficha['name'] }}» aparezca.
                                @else
                                    El ancestro pendiente ya no existe; revisá la dependencia de esta unidad.
                                @endif
                            </p>
                        </div>
                    @endif

                    <div class="org-divider"></div>

                    <form class="org-move" method="POST" action="{{ route('admin.org-units.move') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ $ficha['id'] }}">
                        <input type="hidden" name="unidad" value="{{ $ficha['id'] }}">

                        <label for="ficha-parent">Mover a</label>
                        <select id="ficha-parent" name="parent_id">
                            <option value="">Sin dependencia (raíz)</option>
                            @foreach ($ficha['parents'] as $parentOptionId => $parentOptionLabel)
                                <option value="{{ $parentOptionId }}" @selected((int) ($ficha['parent_id'] ?? 0) === (int) $parentOptionId)>{{ $parentOptionLabel }}</option>
                            @endforeach
                        </select>

                        <div class="org-move-row">
                            <span class="org-move-field">
                                <label for="ficha-position">Posición (0 = primera)</label>
                                <input id="ficha-position" name="position" type="number" min="0" max="{{ $ficha['max_position'] }}" value="{{ $ficha['order'] }}">
                            </span>
                            <button class="btn btn-sm" type="submit">Mover</button>
                        </div>

                        <p class="help">Se mueve la unidad con todas sus dependencias; la ruta del portal se recalcula sola. La posición empieza en 0.</p>
                    </form>

                    <div class="org-actions">
                        <a class="btn btn-primary" href="{{ route('admin.org-units.edit', $ficha['id']) }}">Editar ficha</a>
                        <a class="btn" href="{{ route('admin.org-units.create') }}">Agregar dependencia</a>

                        @if ($ficha['public_url'] !== null)
                            <a class="btn" href="{{ $ficha['public_url'] }}" target="_blank" rel="noopener">Ver en el portal ↗</a>
                        @else
                            <span class="org-action-off">Ver en el portal ↗</span>
                        @endif
                    </div>

                    <div class="org-danger">
                        <p>Eliminar la unidad no borra sus dependencias: se mueven al nivel superior y el registro queda archivado.</p>
                        <form method="POST" action="{{ route('admin.org-units.destroy', $ficha['id']) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">Eliminar {{ $ficha['name'] }}</button>
                        </form>
                    </div>
                </div>
            </aside>
        @endif
    </div>
</div>
</body>
</html>
