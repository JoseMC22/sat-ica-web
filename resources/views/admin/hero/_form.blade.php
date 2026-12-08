@php
    /*
     | Editor of the home hero ("banner principal", S1-S4).
     |
     | Contract: $hero (App\Models\HeroSection), $action, $method (PUT),
     | $submitLabel. The hero is the only <h1> of the portada, so the fields are
     | the ones the visitor actually reads: the background photograph of the
     | first slide, the title, the lead and the two calls to action.
     |
     | The textarea and the file input cannot use x-accessible-field (it renders
     | an <input>), so they repeat its wiring by hand: same utilities, visible
     | label, hint, aria-describedby, aria-invalid and the server-side error.
     */
    $currentImage = $hero->imageUrl();
    $leadError = $errors->first('lead');
    $imageError = $errors->first('background_image');
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-3">
            <label for="background_image" class="text-fluid-sm font-semibold text-ink-800">Imagen del banner principal</label>
            <p id="background_image-help" class="text-fluid-sm text-ink-600">
                Es el fondo del primer slide del hero. JPG, PNG o WebP de hasta 5 MB; se recomienda
                1920 × 640 px. Se convierte automáticamente a WebP sin metadatos. Sin imagen, la
                portada sigue mostrando la fotografía institucional del frontis.
            </p>
            <input id="background_image"
                   name="background_image"
                   type="file"
                   accept="image/jpeg,image/png,image/webp"
                   aria-describedby="background_image-help background_image-status background_image-problem"
                   data-file-max-bytes="{{ \max(1, (int) \config('image.max_size', 5120)) * 1024 }}"
                   data-file-status="background_image-status"
                   data-file-problem="background_image-problem"
                   @if ($imageError) aria-invalid="true" @endif
                   class="w-full rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
            {{-- Reviewed as soon as the file is chosen: the browser knows the
                 weight and the format, the server only finds out once the
                 transfer already happened (S2). --}}
            <p id="background_image-status" class="text-fluid-sm text-ink-600" role="status" aria-live="polite" hidden></p>
            <p id="background_image-problem" class="text-fluid-sm font-semibold text-red-800" role="alert" hidden></p>
            @if ($imageError)
                <p class="text-fluid-sm font-semibold text-red-800">{{ $imageError }}</p>
            @endif

            @if ($currentImage !== null)
                <img src="{{ $currentImage }}"
                     alt=""
                     width="768"
                     height="192"
                     loading="lazy"
                     decoding="async"
                     class="h-32 w-full max-w-2xl rounded-lg border border-ink-300 object-cover">
                <p class="text-fluid-sm text-ink-600">Imagen actual: {{ $hero->background_image_path }}</p>
            @else
                <p class="text-fluid-sm text-ink-600">Hoy la portada muestra la fotografía del frontis (frontis.jpeg).</p>
            @endif
        </div>

        <x-accessible-field
            name="title"
            label="Título principal"
            :value="$hero->title"
            :required="true"
            help="Es el único título de nivel 1 de la portada y el que leen los buscadores."
        />

        <div class="flex flex-col gap-3">
            <label for="lead" class="text-fluid-sm font-semibold text-ink-800">
                Bajada
                <span class="text-red-700" aria-hidden="true">*</span>
            </label>
            <p id="lead-help" class="text-fluid-sm text-ink-600">
                Dos o tres líneas que explican qué encuentra el visitante en el sitio.
            </p>
            <textarea id="lead"
                      name="lead"
                      rows="4"
                      required
                      aria-required="true"
                      aria-describedby="lead-help{{ $leadError ? ' lead-error' : '' }}"
                      @if ($leadError) aria-invalid="true" @endif
                      class="w-full rounded-lg border bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm placeholder:text-ink-600 focus-visible:outline-3 focus-visible:outline-offset-2 {{ $leadError ? 'border-red-600 focus-visible:outline-red-700' : 'border-ink-300 focus-visible:outline-brand-700' }}">{{ old('lead', $hero->lead) }}</textarea>
            @if ($leadError)
                <p id="lead-error" class="text-fluid-sm font-semibold text-red-800">{{ $leadError }}</p>
            @endif
        </div>

        <x-accessible-field
            name="primary_cta_label"
            label="Botón principal · texto"
            :value="$hero->primary_cta_label"
            :required="true"
            help="Texto del botón principal del hero, por ejemplo «Conoce la institución»."
        />

        <x-accessible-field
            name="primary_cta_url"
            label="Botón principal · destino"
            :value="$hero->primary_cta_url"
            :required="true"
            autocomplete="off"
            placeholder="/quienes-somos"
            help="Una ruta del sitio (/quienes-somos), un ancla (#noticias) o una dirección http/https."
        />

        <x-accessible-field
            name="secondary_cta_label"
            label="Botón secundario · texto"
            :value="$hero->secondary_cta_label"
            :required="true"
            help="Texto del segundo botón del hero, por ejemplo «Últimas noticias»."
        />

        <x-accessible-field
            name="secondary_cta_url"
            label="Botón secundario · destino"
            :value="$hero->secondary_cta_url"
            :required="true"
            autocomplete="off"
            placeholder="#noticias"
            help="Mismas opciones que el botón principal: ruta interna, ancla o dirección http/https."
        />

        <div class="flex flex-wrap gap-3">
            <x-button-link :href="route('home')" variant="secondary">Cancelar</x-button-link>
            <x-button-link type="submit" variant="primary">{{ $submitLabel }}</x-button-link>
        </div>
    </div>
</form>
