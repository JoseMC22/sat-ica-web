@php
    /*
     | Shared organizational unit form (create/edit), S9.
     |
     | Contract: $unit (OrgUnit|null), $parents (id => indented label),
     | $action, $method (POST|PUT), $submitLabel. CSRF and method spoofing are
     | emitted here; the hierarchy itself (path/depth/order) is derived by the
     | server, never typed by the editor.
     */
    $unit = $unit ?? null;
    $isEdit = $unit instanceof \App\Models\OrgUnit;
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-3">
            <label for="parent_id" class="text-fluid-sm font-semibold text-ink-800">Depende de</label>
            <p id="parent_id-help" class="text-fluid-sm text-ink-600">
                Unidad de la que depende esta dependencia. Vacío para una unidad de primer nivel.
            </p>
            <select id="parent_id"
                    name="parent_id"
                    aria-describedby="parent_id-help"
                    class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
                <option value="">Sin dependencia (raíz)</option>
                @foreach ($parents as $parentId => $parentLabel)
                    <option value="{{ $parentId }}" @selected((int) old('parent_id', $unit?->parent_id ?? 0) === (int) $parentId)>
                        {{ $parentLabel }}
                    </option>
                @endforeach
            </select>
        </div>

        <x-accessible-field
            name="name"
            label="Nombre de la unidad"
            :value="$unit?->name"
            :required="true"
            help="Denominación oficial de la unidad orgánica o dependencia."
        />

        <x-accessible-field
            name="qualified_id"
            label="Identificador institucional"
            :value="$unit?->qualified_id"
            help="Opcional. Código o sigla con la que se identifica la unidad internamente."
        />

        <x-accessible-field
            name="head_title"
            label="Cargo del responsable"
            :value="$unit?->head_title"
            help="Opcional. Por ejemplo: Gerente de Administración Tributaria."
        />

        <x-accessible-field
            name="head_name"
            label="Nombre del responsable"
            :value="$unit?->head_name"
            help="Opcional. Se publica junto al cargo en el organigrama."
        />

        <x-accessible-field
            name="email"
            label="Correo de contacto"
            type="email"
            :value="$unit?->email"
            autocomplete="off"
            help="Opcional. Se publica como enlace de correo de la unidad."
        />

        <x-accessible-field
            name="phone"
            label="Teléfono de contacto"
            type="tel"
            :value="$unit?->phone"
            autocomplete="off"
            help="Opcional. Solo números, espacios y los signos + ( ) - ."
        />

        <div class="flex flex-col gap-3">
            <label for="photo" class="text-fluid-sm font-semibold text-ink-800">Fotografía</label>
            <p id="photo-help" class="text-fluid-sm text-ink-600">
                Opcional. JPG, PNG o WebP de hasta 5 MB. Se convierte automáticamente a WebP sin metadatos.
                Conviene cuadrada (1:1) de 800 × 800 px como recomendado, con 400 × 400 px como
                mínimo, y con fondo parejo: en el organigrama se
                muestra recortada en un círculo de 48 px. Si no cargás foto, la ficha muestra las iniciales
                del responsable.
            </p>
            <input id="photo"
                   name="photo"
                   type="file"
                   accept="image/jpeg,image/png,image/webp"
                   aria-describedby="photo-help"
                   class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
            @if ($isEdit && filled($unit?->photo_path))
                <p class="text-fluid-sm text-ink-600">Fotografía actual: {{ $unit->photo_path }}</p>
            @endif
        </div>

        <div class="flex items-start gap-3">
            <input type="hidden" name="published" value="0">
            <input id="published"
                   name="published"
                   type="checkbox"
                   value="1"
                   @checked((bool) old('published', $unit?->published))
                   aria-describedby="published-help"
                   class="mt-1 size-5 rounded border-ink-300 text-brand-700">
            <span class="flex flex-col gap-1">
                <label for="published" class="text-fluid-sm font-semibold text-ink-800">Publicada</label>
                <span id="published-help" class="text-fluid-sm text-ink-600">
                    Solo las unidades publicadas aparecen en el organigrama público. Si una unidad no está
                    publicada, tampoco se muestran sus dependencias.
                </span>
            </span>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button-link :href="route('admin.org-units.index')" variant="secondary">Cancelar</x-button-link>
            <x-button-link type="submit" variant="primary">{{ $submitLabel }}</x-button-link>
        </div>
    </div>
</form>
