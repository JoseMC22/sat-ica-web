@extends('layouts.public')

@section('title', 'Normativa')
@section('description', 'Normativa legal institucional de la Superintendencia de Administración Tributaria de Ica: leyes, normas, resoluciones y directivas.')

@section('content')
    @php
        /*
         | Public normativa listing (S10).
         |
         | Documents arrive already filtered by the `published` scope and grouped
         | by `document_type` from the route. The `?type=` filter is a plain GET
         | form: no JavaScript, no client-side state, and the server ignores any
         | value outside the whitelist in App\Models\LegalDocument::TYPE_LABELS.
         */
    @endphp

    <section aria-labelledby="normativa-titulo" class="bg-white">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <div class="flex flex-col gap-3">
                <p class="text-fluid-sm font-semibold uppercase tracking-widest text-brand-700">Marco legal</p>
                <h1 id="normativa-titulo" class="text-fluid-display font-bold text-balance text-ink-900">
                    Normativa
                </h1>
                <p class="max-w-prose text-fluid-lead text-ink-700">
                    Leyes, normas, resoluciones y directivas que rigen la actuación de la institución.
                </p>
            </div>

            <form method="GET" action="{{ route('normativa.public') }}" class="mt-8 flex flex-wrap items-end gap-3">
                <div class="flex flex-col gap-2">
                    <label for="normativa-type" class="text-fluid-sm font-semibold text-ink-800">Tipo de documento</label>
                    <select id="normativa-type"
                            name="type"
                            class="rounded-lg border border-ink-300 bg-white px-3 py-3 text-fluid-base text-ink-900 shadow-sm">
                        <option value="">Todos los tipos</option>
                        @foreach ($types as $type => $label)
                            <option value="{{ $type }}" @selected($selectedType === $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button-link type="submit" variant="secondary">Filtrar</x-button-link>
            </form>
        </div>
    </section>

    <section aria-labelledby="documentos-normativa-titulo" class="bg-ink-50">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <h2 id="documentos-normativa-titulo" class="text-fluid-title font-bold text-ink-900">Documentos normativos</h2>

            @if ($documents->isEmpty())
                <div class="mt-8 max-w-prose">
                    <x-card>
                        <p class="text-fluid-lead font-semibold text-ink-900">No hay documentos publicados para esta selección.</p>
                        <p>Vuelve a intentarlo con otro tipo de documento o consulta la normativa completa.</p>
                        <x-status-badge variant="info">Sin resultados</x-status-badge>
                    </x-card>
                </div>
            @else
                <div class="mt-8 space-y-12">
                    @foreach ($types as $type => $label)
                        @continue(! $documents->has($type))

                        <section id="normativa-{{ $type }}"
                                 aria-labelledby="normativa-{{ $type }}-titulo"
                                 class="scroll-mt-28">
                            <x-section-heading :id="'normativa-' . $type . '-titulo'">{{ $label }}</x-section-heading>

                            <ul class="mt-6 grid gap-6 md:grid-cols-2">
                                @foreach ($documents->get($type) as $document)
                                    <li>
                                        <x-card as="article" :heading="$document->title">
                                            @if (filled($document->summary))
                                                <p>{{ $document->summary }}</p>
                                            @endif

                                            @if ($document->published_at !== null)
                                                <p class="text-fluid-sm text-ink-600">
                                                    Publicado el <time datetime="{{ $document->published_at->toDateString() }}">{{ $document->published_at->format('d/m/Y') }}</time>
                                                </p>
                                            @endif

                                            <x-slot:footer>
                                                @if ($document->fileUrl() !== null)
                                                    <a href="{{ $document->fileUrl() }}"
                                                       aria-label="Descargar {{ $document->title }} (archivo {{ $document->fileTypeLabel() }})"
                                                       class="inline-flex items-center gap-2 rounded-lg border border-brand-700 px-4 py-3 text-fluid-sm font-semibold text-brand-800 hover:bg-brand-50">
                                                        Descargar {{ $document->fileTypeLabel() }}
                                                    </a>
                                                @else
                                                    <x-status-badge variant="neutral">Sin archivo adjunto</x-status-badge>
                                                @endif
                                            </x-slot:footer>
                                        </x-card>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
