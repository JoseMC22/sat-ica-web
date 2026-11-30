@extends('layouts.public')

@section('title', 'Normativa')
@section('description', 'Normativa legal institucional de la Superintendencia de Administración Tributaria de Ica: leyes, normas, resoluciones y directivas.')

@section('content')
    @php
        /*
         | Public normativa listing (S10) — body markup and classes ported from
         | artboard design/sat-ica-public/05-normativa.html (`.wrap`,
         | `.pagehead`, `form.filterbar` + `.field`, `.listbg`, `.group-head`,
         | `.group-title`, `.doc-cols`, `article.doc`, `a.down`).
         |
         | Documents arrive already filtered by the `published` scope and grouped
         | by `document_type` from the route. The `?type=` filter is a plain GET
         | form: no JavaScript, no client-side state, and the server ignores any
         | value outside the whitelist in App\Models\LegalDocument::TYPE_LABELS.
         */
    @endphp

    <div class="wrap">
        <div class="pagehead">
            <p class="eyebrow">Marco legal</p>
            <h1 id="normativa-titulo" class="page-title scroll-mt-28">Normativa</h1>
            <p class="lead">Leyes, normas, resoluciones y directivas que rigen la actuación de la institución.</p>
        </div>

        <form class="filterbar" method="GET" action="{{ route('normativa.public') }}">
            <div class="field">
                <label for="normativa-type">Tipo de documento</label>
                <select id="normativa-type" name="type">
                    <option value="">Todos los tipos</option>
                    @foreach ($types as $type => $label)
                        <option value="{{ $type }}" @selected($selectedType === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btnsec">Filtrar</button>
        </form>
    </div>

    <div class="listbg">
        <div class="wrap pb-16">
            @if ($documents->isEmpty())
                <div class="max-w-prose py-8">
                    <x-card>
                        <p class="text-fluid-lead font-semibold text-ink-900">No hay documentos publicados para esta selección.</p>
                        <p>Vuelve a intentarlo con otro tipo de documento o consulta la normativa completa.</p>
                        <x-status-badge variant="info">Sin resultados</x-status-badge>
                    </x-card>
                </div>
            @else
                @foreach ($types as $type => $label)
                    @continue(! $documents->has($type))

                    <section id="normativa-{{ $type }}"
                             aria-labelledby="normativa-{{ $type }}-titulo"
                             class="scroll-mt-28">
                        <div class="group-head">
                            <span class="eyebrow">Marco legal</span>
                            <h2 id="normativa-{{ $type }}-titulo" class="group-title">{{ $label }}</h2>
                        </div>

                        <div class="doc-cols">
                            @foreach ($documents->get($type) as $document)
                                <article class="doc">
                                    <h3>{{ $document->title }}</h3>

                                    @if (filled($document->summary))
                                        <p>{{ $document->summary }}</p>
                                    @endif

                                    @if ($document->published_at !== null)
                                        <time datetime="{{ $document->published_at->toDateString() }}">Publicado el {{ $document->published_at->format('d/m/Y') }}</time>
                                    @endif

                                    @if ($document->fileUrl() !== null)
                                        <a class="down"
                                           href="{{ $document->fileUrl() }}"
                                           aria-label="Descargar {{ $document->title }} (archivo {{ $document->fileTypeLabel() }})">
                                            <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M8 2v8m0 0 3-3M8 10 5 7M3 13h10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>Descargar {{ $document->fileTypeLabel() }}
                                        </a>
                                    @else
                                        <x-status-badge variant="neutral">Sin archivo adjunto</x-status-badge>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endif
        </div>
    </div>
@endsection
