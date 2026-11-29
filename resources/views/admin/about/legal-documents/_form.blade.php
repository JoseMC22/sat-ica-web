@php
    /*
     | Shared legal document form (create/edit), S10.
     |
     | Contract: $document (App\Models\LegalDocument|null), $types (key => label),
     | $action, $method (POST|PUT), $submitLabel. The file is required when the
     | document is created and optional on update; its content (MIME + magic
     | bytes) is validated by App\Services\SecureFileUpload::uploadDocument().
     */
    $document = $document ?? null;
    $isEdit = $document instanceof \App\Models\LegalDocument;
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
            :value="$document?->title"
            :required="true"
            help="Denominación oficial del documento normativo."
        />

        <x-accessible-field
            name="slug"
            label="Slug"
            :value="$document?->slug"
            :required="true"
            autocomplete="off"
            help="Identificador para la URL: solo minúsculas, números y guiones."
        />

        <div class="flex flex-col gap-3">
            <label for="document_type" class="text-fluid-sm font-semibold text-ink-800">Tipo de documento</label>
            <select id="document_type"
                    name="document_type"
                    class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
                @foreach ($types as $type => $label)
                    <option value="{{ $type }}" @selected(old('document_type', $document?->document_type ?? 'norma') === $type)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-3">
            <label for="summary" class="text-fluid-sm font-semibold text-ink-800">Resumen</label>
            <p id="summary-help" class="text-fluid-sm text-ink-600">
                Opcional. Texto plano que se muestra junto al documento (máximo 1000 caracteres).
            </p>
            <textarea id="summary"
                      name="summary"
                      rows="4"
                      aria-describedby="summary-help"
                      class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">{{ old('summary', $document?->summary) }}</textarea>
        </div>

        <div class="flex flex-col gap-3">
            <label for="file" class="text-fluid-sm font-semibold text-ink-800">
                Archivo del documento
                @if (! $isEdit)
                    <span class="text-red-700" aria-hidden="true">*</span>
                @endif
            </label>
            <p id="file-help" class="text-fluid-sm text-ink-600">
                PDF, JPG, PNG o WebP de hasta 5 MB. El archivo se guarda sin recodificar, para no alterar el
                documento oficial.
            </p>
            <input id="file"
                   name="file"
                   type="file"
                   accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
                   aria-describedby="file-help"
                   @if (! $isEdit) required @endif
                   class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
            @if ($isEdit && filled($document?->file_path))
                <p class="text-fluid-sm text-ink-600">Archivo actual: {{ $document->file_path }}</p>
            @endif
        </div>

        <x-accessible-field
            name="published_at"
            label="Fecha de publicación"
            type="date"
            :value="$document?->published_at?->format('Y-m-d')"
            help="Opcional. Fecha oficial con la que se publica el documento."
        />

        <div class="flex items-start gap-3">
            <input type="hidden" name="published" value="0">
            <input id="published"
                   name="published"
                   type="checkbox"
                   value="1"
                   @checked((bool) old('published', $document?->published))
                   aria-describedby="published-help"
                   class="mt-1 size-5 rounded border-ink-300 text-brand-700">
            <span class="flex flex-col gap-1">
                <label for="published" class="text-fluid-sm font-semibold text-ink-800">Publicado</label>
                <span id="published-help" class="text-fluid-sm text-ink-600">
                    Solo los documentos publicados aparecen en la página de normativa.
                </span>
            </span>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button-link :href="route('admin.legal-documents.index')" variant="secondary">Cancelar</x-button-link>
            <x-button-link type="submit" variant="primary">{{ $submitLabel }}</x-button-link>
        </div>
    </div>
</form>
