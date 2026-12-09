@php
    /*
     | Shared category form (create/edit), S3.
     |
     | Contract: $category (Category|null), $action, $method (POST|PUT) and
     | $submitLabel. The same partial is included by the listing (new category
     | panel) and by the edit screen, so label, hint, error text and ARIA wiring
     | stay identical in both. CSRF and method spoofing are emitted here.
     |
     | The slug is optional on creation: the server generates it from the name
     | with Str::slug and checks its uniqueness, so a generated slug that is
     | already taken comes back as a field error instead of a database error.
     |
     | `$slugLocked` (S5) comes from CategoryController::slugIsLocked(): while an
     | article links to the category the field is disabled, exactly like the
     | slug of a published article in the news editor, and the server keeps the
     | stored value instead of deriving a new one.
     */
    $category = $category ?? null;
    $isEdit = $category instanceof \App\Models\Category;
    $slugLocked = $slugLocked ?? false;
@endphp

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="flex flex-col gap-6">
        <x-accessible-field
            name="name"
            label="Nombre"
            :value="$category?->name"
            :required="true"
            help="Denominación que se muestra en la bandeja de noticias y en el portal."
        />

        <x-accessible-field
            name="slug"
            label="Slug (URL)"
            :value="$category?->slug"
            placeholder="comunicados-oficiales"
            autocomplete="off"
            :disabled="$slugLocked"
            :help="$slugLocked
                ? 'El slug queda fijo porque hay noticias que lo usan como enlace: cambiarlo rompería esos enlaces. Se puede editar mientras ninguna noticia use la categoría.'
                : 'Solo minúsculas, números y guiones. Si se deja vacío se genera a partir del nombre. Cambialo sólo mientras ninguna noticia lo use como enlace.'"
        />

        <div class="flex flex-col gap-3">
            <label for="description" class="text-fluid-sm font-semibold text-ink-800">Descripción</label>
            <p id="description-help" class="text-fluid-sm text-ink-600">
                Opcional, hasta 500 caracteres. Para qué sirve la categoría dentro de la sección de noticias.
            </p>
            <textarea id="description"
                      name="description"
                      rows="3"
                      maxlength="500"
                      aria-describedby="description-help"
                      class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">{{ old('description', $category?->description) }}</textarea>
            @error('description')
                <p class="text-fluid-sm font-semibold text-red-800">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button-link :href="route('admin.categories.index')" variant="secondary">Cancelar</x-button-link>
            <x-button-link type="submit" variant="primary">{{ $submitLabel }}</x-button-link>
        </div>
    </div>
</form>
