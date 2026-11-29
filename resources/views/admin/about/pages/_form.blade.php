@php
    /*
     | Shared institutional page form (create/edit), S10.
     |
     | Contract: $page (App\Models\AboutPage|null), $action, $method
     | (POST|PUT), $submitLabel. CSRF and method spoofing are emitted here; the
     | body is the only rich field (purified by HTMLPurifier on submit).
     */
    $page = $page ?? null;
    $isEdit = $page instanceof \App\Models\AboutPage;
    $contentMax = \App\Http\Requests\AboutPageRequest::MAX_CONTENT;
@endphp

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="flex flex-col gap-6">
        <x-accessible-field
            name="key"
            label="Clave de la página"
            :value="$page?->key"
            :required="true"
            autocomplete="off"
            help="Identificador estable: mision, vision, valores, historia o transparencia. Solo minúsculas, números y guiones."
        />

        <x-accessible-field
            name="title"
            label="Título"
            :value="$page?->title"
            :required="true"
            help="Encabezado que se muestra en la página pública."
        />

        <x-accessible-field
            name="excerpt"
            label="Resumen"
            :value="$page?->excerpt"
            help="Opcional. Texto introductorio breve que acompaña al título (máximo 500 caracteres)."
        />

        <div class="flex flex-col gap-3">
            <label for="content" class="text-fluid-sm font-semibold text-ink-800">Contenido</label>
            <p id="content-help" class="text-fluid-sm text-ink-600">
                Admite HTML limitado (párrafos, listas, énfasis y enlaces). El contenido se sanitiza al guardar.
                Máximo {{ $contentMax }} caracteres.
            </p>
            <textarea id="content"
                      name="content"
                      rows="12"
                      aria-describedby="content-help"
                      class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">{{ old('content', $page?->content) }}</textarea>
        </div>

        <div class="flex items-start gap-3">
            <input type="hidden" name="published" value="0">
            <input id="published"
                   name="published"
                   type="checkbox"
                   value="1"
                   @checked((bool) old('published', $page?->published))
                   aria-describedby="published-help"
                   class="mt-1 size-5 rounded border-ink-300 text-brand-700">
            <span class="flex flex-col gap-1">
                <label for="published" class="text-fluid-sm font-semibold text-ink-800">Publicada</label>
                <span id="published-help" class="text-fluid-sm text-ink-600">
                    Solo las páginas publicadas aparecen en el sitio. Una página en borrador nunca es visible
                    para el público.
                </span>
            </span>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button-link :href="route('admin.about-pages.index')" variant="secondary">Cancelar</x-button-link>
            <x-button-link type="submit" variant="primary">{{ $submitLabel }}</x-button-link>
        </div>
    </div>
</form>
