@php
    /*
     | Shared banner form (create/edit), S8.
     |
     | Contract: $banner (Banner|null), $zones (id => name), $statuses, $action,
     | $method (POST|PUT), $submitLabel. Every field is rendered through the
     | accessible component so the label, hint, error text and ARIA wiring stay
     | identical in both screens; CSRF + method spoofing are emitted here.
     */
    $banner = $banner ?? null;
    $isEdit = $banner instanceof \App\Models\Banner;
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-3">
            <label for="banner_zone_id" class="text-fluid-sm font-semibold text-ink-800">Zona de visualización</label>
            <p id="banner_zone_id-help" class="text-fluid-sm text-ink-600">
                El carrusel de la portada muestra los avisos de esta zona y recorta la creatividad a
                su proporción (1280 × 320). Es el único espacio publicitario que el sitio renderiza
                hoy: un banner sin zona no aparece en ninguna parte.
            </p>
            <select id="banner_zone_id"
                    name="banner_zone_id"
                    aria-describedby="banner_zone_id-help"
                    class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
                <option value="">Sin zona asignada</option>
                @foreach ($zones as $zoneId => $zoneName)
                    <option value="{{ $zoneId }}" @selected((int) old('banner_zone_id', $banner?->banner_zone_id ?? $selectedZoneId ?? null) === (int) $zoneId)>{{ $zoneName }}</option>
                @endforeach
            </select>
        </div>

        <x-accessible-field
            name="title"
            label="Título"
            :value="$banner?->title"
            :required="true"
            help="Nombre interno de la campaña. Se muestra en el panel y en el texto alternativo por defecto."
        />

        <x-accessible-field
            name="alt_text"
            label="Texto alternativo"
            :value="$banner?->alt_text"
            help="Describe la imagen para quienes usan lectores de pantalla."
        />

        <x-accessible-field
            name="link_url"
            label="Enlace de destino"
            type="url"
            :value="$banner?->link_url"
            autocomplete="off"
            placeholder="https://"
            help="Acepta direcciones http o https, también de otros sitios. En el carrusel abre en una pestaña nueva cuando el destino es externo."
        />

        <x-accessible-field
            name="cta_label"
            label="Texto del enlace (opcional)"
            :value="$banner?->cta_label"
            placeholder="Ver más…"
            help="Lo que dice el botón que acompaña al aviso en el carrusel de la portada. Vacío = «Ver más…»."
        />

        <div class="flex items-start gap-3">
            <input type="hidden" name="is_clickable" value="0">
            <input id="is_clickable"
                   name="is_clickable"
                   type="checkbox"
                   value="1"
                   @checked((bool) old('is_clickable', $banner?->is_clickable))
                   aria-describedby="is_clickable-help"
                   class="mt-1 size-5 rounded border-ink-300 text-brand-700">
            <span class="flex flex-col gap-1">
                <label for="is_clickable" class="text-fluid-sm font-semibold text-ink-800">Banner clicable</label>
                <span id="is_clickable-help" class="text-fluid-sm text-ink-600">
                    Si se desactiva, el banner se muestra pero no registra clics ni redirige.
                </span>
            </span>
        </div>

        <x-accessible-field
            name="weight"
            label="Peso de rotación"
            type="number"
            :value="$banner?->weight ?? 1"
            help="Entre 1 y 100. Un peso mayor se muestra con más frecuencia frente a los banners de la misma zona."
        />

        <x-accessible-field
            name="starts_at"
            label="Inicio de vigencia"
            type="datetime-local"
            :value="$banner?->starts_at?->format('Y-m-d\TH:i')"
            help="Opcional. Sin fecha de inicio el banner se muestra de inmediato."
        />

        <x-accessible-field
            name="ends_at"
            label="Fin de vigencia"
            type="datetime-local"
            :value="$banner?->ends_at?->format('Y-m-d\TH:i')"
            help="Opcional. Al vencer, el banner pasa a expirado automáticamente."
        />

        <div class="flex flex-col gap-3">
            <label for="status" class="text-fluid-sm font-semibold text-ink-800">Estado</label>
            <select id="status"
                    name="status"
                    class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(old('status', $banner?->status ?? 'draft') === $status)>{{ \App\Http\Controllers\Admin\BannerController::STATUS_LABELS[$status] ?? $status }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-3">
            <label for="image" class="text-fluid-sm font-semibold text-ink-800">
                Imagen
                @if (! $isEdit)
                    <span class="text-red-700" aria-hidden="true">*</span>
                @endif
            </label>
            <p id="image-help" class="text-fluid-sm text-ink-600">
                JPG, PNG o WebP de hasta 5 MB. Se convierte automáticamente a WebP sin metadatos.
            </p>
            <input id="image"
                   name="image"
                   type="file"
                   accept="image/jpeg,image/png,image/webp"
                   aria-describedby="image-help"
                   @if (! $isEdit) required @endif
                   class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
            @if ($isEdit && filled($banner?->image_path))
                <p class="text-fluid-sm text-ink-600">Imagen actual: {{ $banner->image_path }}</p>
            @endif
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button-link :href="route('admin.banners.index')" variant="secondary">Cancelar</x-button-link>
            <x-button-link type="submit" variant="primary">{{ $submitLabel }}</x-button-link>
        </div>
    </div>
</form>
