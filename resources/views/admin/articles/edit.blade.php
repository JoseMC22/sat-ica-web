{{-- Administración · Noticias — editor de un artículo, implementación del
     artboard design/sat-ica-admin-article-edit/01-editor-enfocado.html.
     Mismo chrome de panel que la bandeja (resources/views/admin/articles/index.blade.php)
     y las clases `.satica-admin` de resources/css/app.css. El bloque "Imagen
     destacada" del artboard sí se implementa desde que Article tiene su propia
     fotografía (S5): sube por App\Services\SecureFileUpload, que la reencodea a
     WebP. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Editar noticia &middot; Administración SAT Ica</title>

    @php
        $cspNonce = request()->attributes->get('csp_nonce');

        if (is_string($cspNonce) && $cspNonce !== '') {
            \Illuminate\Support\Facades\Vite::useCspNonce($cspNonce);
        }

        $statusLabels = ['draft' => 'Borrador', 'published' => 'Publicado', 'archived' => 'Archivado'];
        $statusClass  = ['draft' => 'b-draft', 'published' => 'b-pub', 'archived' => 'b-arch'];

        $current = 'admin.articles.index';

        // Resumen de errores: un enlace por campo inválido, con el mismo id que
        // el control correspondiente del formulario (S5).
        $fieldLabels = [
            'title'        => 'Título',
            'slug'         => 'Slug',
            'excerpt'      => 'Resumen',
            'content'      => 'Cuerpo de la noticia',
            'category_id'  => 'Categoría',
            'image'        => 'Imagen destacada',
            'status'       => 'Estado',
            'published_at' => 'Fecha de publicación',
        ];

        $publiclyVisible = $article->status === 'published'
            && $article->published_at !== null
            && $article->published_at->lte(now());

        // "05 ene 2026, 09:12": Carbon's Spanish short month carries a trailing
        // period that the design does not print.
        $editedAt = $article->updated_at !== null
            ? \str_replace('.', '', $article->updated_at->locale('es')->translatedFormat('d M Y, H:i'))
            : '—';

        $authorName = $article->user?->name ?? 'Sin autor';

        $publishedNote = $article->published_at !== null
            ? 'Publicada el ' . \str_replace('.', '', $article->published_at->locale('es')->translatedFormat('d M Y')) . ' a las ' . $article->published_at->format('H:i') . '. Editarla cambia el orden del listado, no la fecha de creación.'
            : 'El estado «Publicado» fija la fecha de hoy si no indicás otra.';

        // La tarjeta "Permisos" explica qué puede hacer el rol actual (S6, S10).
        $roleLabel = auth()->user()?->getRoleNames()->first() ?? 'editor';
        $roleScope = 'permite editar y publicar cualquier artículo de la redacción';
    @endphp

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
    <p class="crumb"><a href="{{ route('admin.articles.index') }}">‹ Volver a Noticias</a></p>

    <div class="page-head">
        <h1>Editar noticia</h1>
        <span class="badge {{ $statusClass[$article->status] ?? 'b-arch' }}">
            <span class="dot"></span>{{ $statusLabels[$article->status] ?? $article->status }}
        </span>
        <p class="meta">Última edición <b>{{ $editedAt }}</b> · {{ $authorName }} · <b>v{{ $version }}</b></p>
    </div>

    @if (session('status'))
        <p class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="alert" role="alert">
            <strong>No se guardó el artículo: {{ $errors->count() }} {{ $errors->count() === 1 ? 'campo necesita corrección' : 'campos necesitan corrección' }}.</strong>
            <ul>
                @foreach ($errors->keys() as $field)
                    <li>
                        <a href="#{{ $field }}">{{ $fieldLabels[$field] ?? $field }}: {{ $errors->first($field) }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="article-form" class="edit-form" method="POST" action="{{ route('admin.articles.update', $article) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="actionbar" role="group" aria-label="Acciones del artículo">
            <span class="unsaved"><span class="mark" aria-hidden="true"></span> Cambios sin guardar</span>
            <div class="right">
                @if ($publiclyVisible)
                    <a class="btn" href="{{ route('noticias.show', $article->slug) }}" target="_blank" rel="noopener">Ver en el sitio ↗</a>
                @else
                    <button class="btn" type="button" disabled>Ver en el sitio ↗</button>
                @endif
                <button class="btn" type="submit" name="save_as" value="draft">Guardar borrador</button>
                <button class="btn btn-primary" type="submit">Guardar cambios</button>
            </div>
        </div>

        <div class="grid-edit">
            <main>
                <section class="card" aria-labelledby="content-h">
                    <div class="card-head">
                        <h2 id="content-h">Contenido</h2>
                        <span class="hint">Los cambios se publican al guardar</span>
                    </div>

                    <div class="card-body">
                        <div>
                            <div class="field-row">
                                <label for="title">Título <span class="req" aria-hidden="true">*</span></label>
                                <span class="counter" id="title-count">{{ mb_strlen((string) old('title', $article->title)) }}/200</span>
                            </div>
                            <input
                                id="title"
                                name="title"
                                type="text"
                                maxlength="200"
                                required
                                value="{{ old('title', $article->title) }}"
                                aria-describedby="title-count{{ $errors->has('title') ? ' title-error' : '' }}"
                                @error('title') aria-invalid="true" @enderror
                            >
                            @error('title')
                                <p class="error-text" id="title-error"><span aria-hidden="true">⚠</span> {{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="slug">Slug (URL)</label>
                            <input
                                id="slug"
                                name="slug"
                                type="text"
                                maxlength="200"
                                value="{{ old('slug', $article->slug) }}"
                                @if ($slugLocked) disabled @else required @endif
                                aria-describedby="slug-help{{ $errors->has('slug') ? ' slug-error' : '' }}"
                                @error('slug') aria-invalid="true" @enderror
                            >
                            <p class="help" id="slug-help">El slug queda fijo después de publicar para no romper los enlaces que ya circulan.</p>
                            @error('slug')
                                <p class="error-text" id="slug-error"><span aria-hidden="true">⚠</span> {{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <div class="field-row">
                                <label for="excerpt">Resumen <span class="req" aria-hidden="true">*</span></label>
                                <span class="counter" id="excerpt-count">{{ mb_strlen((string) old('excerpt', $article->excerpt)) }}/500</span>
                            </div>
                            <textarea
                                id="excerpt"
                                name="excerpt"
                                rows="3"
                                maxlength="500"
                                aria-describedby="excerpt-count{{ $errors->has('excerpt') ? ' excerpt-error' : '' }}"
                                @error('excerpt') aria-invalid="true" @enderror
                            >{{ old('excerpt', $article->excerpt) }}</textarea>
                            @error('excerpt')
                                <p class="error-text" id="excerpt-error"><span aria-hidden="true">⚠</span> {{ $message }}</p>
                            @enderror
                        </div>

                        <div class="body-field">
                            <label for="content">Cuerpo de la noticia <span class="req" aria-hidden="true">*</span></label>
                            {{-- Los formatos se escriben directamente en el cuerpo:
                                 sin JavaScript en esta pantalla, la barra enumera los
                                 formatos admitidos (mismos que purifica SafeInput). --}}
                            <div class="body-toolbar" role="group" aria-label="Formatos admitidos en el cuerpo">
                                <span class="fmt">Negrita</span>
                                <span class="fmt">Cursiva</span>
                                <span class="fmt">Lista</span>
                                <span class="fmt">Enlace</span>
                                <span class="fmt">Tabla</span>
                            </div>
                            <textarea
                                id="content"
                                name="content"
                                required
                                aria-describedby="body-help{{ $errors->has('content') ? ' content-error' : '' }}"
                                @error('content') aria-invalid="true" @enderror
                            >{{ old('content', $article->content) }}</textarea>
                            <p class="help" id="body-help">Separá los párrafos con una línea en blanco. Se admiten negritas, listas, enlaces y tablas.</p>
                            @error('content')
                                <p class="error-text" id="content-error"><span aria-hidden="true">⚠</span> {{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>
            </main>

            <aside aria-label="Metadatos y acciones del artículo">
                <section class="card" aria-labelledby="publish-h">
                    <div class="card-head">
                        <h2 id="publish-h">Publicación</h2>
                    </div>

                    <div class="card-body">
                        <div>
                            <label for="status">Estado</label>
                            <select
                                id="status"
                                name="status"
                                aria-describedby="status-help{{ $errors->has('status') ? ' status-error' : '' }}"
                                @error('status') aria-invalid="true" @enderror
                            >
                                @foreach ($statusLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $article->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="help" id="status-help">Al pasar a borrador deja de verse en el portal hasta que lo publiques de nuevo.</p>
                            @error('status')
                                <p class="error-text" id="status-error"><span aria-hidden="true">⚠</span> {{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="published_at">Fecha de publicación</label>
                            <input
                                id="published_at"
                                name="published_at"
                                type="date"
                                value="{{ old('published_at', $article->published_at?->toDateString()) }}"
                                aria-describedby="published-at-help{{ $errors->has('published_at') ? ' published-at-error' : '' }}"
                                @error('published_at') aria-invalid="true" @enderror
                            >
                            <p class="side-note" id="published-at-help">{{ $publishedNote }}</p>
                            @error('published_at')
                                <p class="error-text" id="published-at-error"><span aria-hidden="true">⚠</span> {{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <section class="card" aria-labelledby="org-h">
                    <div class="card-head">
                        <h2 id="org-h">Organización</h2>
                    </div>

                    <div class="card-body">
                        <div>
                            <label for="category_id">Categoría</label>
                            <select
                                id="category_id"
                                name="category_id"
                                aria-describedby="category-help{{ $errors->has('category_id') ? ' category-error' : '' }}"
                                @error('category_id') aria-invalid="true" @enderror
                            >
                                <option value="">Sin categoría</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id', $article->category_id) === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <p class="help" id="category-help">Se usa para agrupar la noticia en el portal.</p>
                            @error('category_id')
                                <p class="error-text" id="category-error"><span aria-hidden="true">⚠</span> {{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="image">Imagen destacada</label>
                            <input
                                id="image"
                                name="image"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                aria-describedby="image-help{{ $errors->has('image') ? ' image-error' : '' }}"
                                @error('image') aria-invalid="true" @enderror
                            >
                            @if (filled($article->image_path))
                                @if (filled($preview = $article->imageUrl()))
                                    <img
                                        id="image-preview"
                                        src="{{ $preview }}"
                                        alt=""
                                        width="640"
                                        height="360"
                                        loading="lazy"
                                        decoding="async"
                                        class="mt-2 aspect-video w-full max-w-md rounded-lg border border-ink-300 object-cover"
                                    >
                                @endif
                                <p class="help" id="image-help">Imagen actual: {{ $article->image_path }}. Subir otra la reemplaza.</p>
                            @else
                                <p class="help" id="image-help">Opcional. JPG, PNG o WebP de hasta 5 MB. Medida recomendada 1600 × 900 px (16:9); mínimo 1200 × 675 px. Se recorta a 16:9 en la tarjeta y en la nota y se convierte a WebP. Sin imagen, la tarjeta usa la figura decorativa.</p>
                            @endif
                            @error('image')
                                <p class="error-text" id="image-error"><span aria-hidden="true">⚠</span> {{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <section class="card" aria-labelledby="perm-h">
                    <div class="card-head">
                        <h2 id="perm-h">Permisos</h2>
                    </div>

                    <div class="card-body">
                        <p class="perm"><span class="tick" aria-hidden="true">✓</span><span>Tu rol <b>{{ $roleLabel }}</b> {{ $roleScope }}.</span></p>
                        <p class="perm"><span class="tick" aria-hidden="true">✓</span><span>Podés asignar categorías y etiquetas.</span></p>
                        <p class="perm muted"><span aria-hidden="true">–</span><span>Eliminar definitivamente queda reservado a administración.</span></p>
                    </div>
                </section>

                <section class="card danger-zone" aria-labelledby="danger-h">
                    <div class="card-head">
                        <h2 id="danger-h">Zona de riesgo</h2>
                    </div>

                    <div class="card-body">
                        <p class="side-note">Archivar saca la noticia del portal de inmediato. Se puede republicar más adelante sin perder el contenido.</p>
                        @if ($article->status === 'archived')
                            <button class="btn btn-danger" type="button" disabled>Artículo archivado</button>
                        @else
                            <button class="btn btn-danger" type="submit" name="archive" value="1">Archivar artículo</button>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    </form>
</div>
</body>
</html>
