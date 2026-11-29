@php
    /*
     | Shared transparency item form (create/edit), S10.
     |
     | Contract: $item (App\Models\TransparencyItem|null), $action, $method
     | (POST|PUT), $submitLabel. The document is required when the item is
     | created and optional on update; its content (MIME + magic bytes) is
     | validated by App\Services\SecureFileUpload::uploadDocument().
     */
    $item = $item ?? null;
    $isEdit = $item instanceof \App\Models\TransparencyItem;
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="flex flex-col gap-6">
        <x-accessible-field
            name="title"
            label="Título"
            :value="$item?->title"
            :required="true"
            help="Denominación oficial del documento de transparencia."
        />

        <x-accessible-field
            name="slug"
            label="Slug"
            :value="$item?->slug"
            :required="true"
            autocomplete="off"
            help="Identificador para la URL: solo minúsculas, números y guiones."
        />

        <div class="flex flex-col gap-3">
            <label for="description" class="text-fluid-sm font-semibold text-ink-800">Descripción</label>
            <p id="description-help" class="text-fluid-sm text-ink-600">
                Opcional. Admite HTML limitado (párrafos, listas, énfasis y enlaces). El contenido se sanitiza al
                guardar.
            </p>
            <textarea id="description"
                      name="description"
                      rows="8"
                      aria-describedby="description-help"
                      class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">{{ old('description', $item?->description) }}</textarea>
        </div>

        <div class="flex flex-col gap-3">
            <label for="document" class="text-fluid-sm font-semibold text-ink-800">
                Archivo del documento
                @if (! $isEdit)
                    <span class="text-red-700" aria-hidden="true">*</span>
                @endif
            </label>
            <p id="document-help" class="text-fluid-sm text-ink-600">
                PDF, JPG, PNG o WebP de hasta 5 MB. El archivo se guarda sin recodificar.
            </p>
            <input id="document"
                   name="document"
                   type="file"
                   accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
                   aria-describedby="document-help"
                   @if (! $isEdit) required @endif
                   class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
            @if ($isEdit && filled($item?->document_path))
                <p class="text-fluid-sm text-ink-600">Archivo actual: {{ $item->document_path }}</p>
            @endif
        </div>

        <x-accessible-field
            name="published_at"
            label="Fecha de publicación"
            type="date"
            :value="$item?->published_at?->format('Y-m-d')"
            help="Opcional. Fecha oficial con la que se publica el documento."
        />

        <div class="flex items-start gap-3">
            <input type="hidden" name="published" value="0">
            <input id="published"
                   name="published"
                   type="checkbox"
                   value="1"
                   @checked((bool) old('published', $item?->published))
                   aria-describedby="published-help"
                   class="mt-1 size-5 rounded border-ink-300 text-brand-700">
            <span class="flex flex-col gap-1">
                <label for="published" class="text-fluid-sm font-semibold text-ink-800">Publicado</label>
                <span id="published-help" class="text-fluid-sm text-ink-600">
                    Solo los documentos publicados aparecen en el portal de transparencia.
                </span>
            </span>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button-link :href="route('admin.transparency-items.index')" variant="secondary">Cancelar</x-button-link>
            <x-button-link type="submit" variant="primary">{{ $submitLabel }}</x-button-link>
        </div>
    </div>
</form>
