@extends('layouts.public')

@section('title', 'Transparencia')
@section('description', 'Portal de transparencia y acceso a la información pública de la Superintendencia de Administración Tributaria de Ica.')

@section('content')
    @php
        /*
         | Public transparency portal (S10, ley de acceso a la información) —
         | body markup and classes ported from artboard
         | design/sat-ica-public/06-transparencia.html (`.wrap`, `.pagehead`,
         | `article.doc`, `.listbg`, `.sec-head`, `.doc-cols`, `a.down`).
         |
         | `$disclosure` is the institutional block editable from the admin
         | module (an about_pages row with the `transparencia` key): its title
         | is the page heading and its body is the 720px intro card. `$items`
         | only contains published transparency items, ordered by publication
         | date. Download links point at the public storage URL of the uploaded
         | document and announce the file type in Spanish. No JavaScript.
         */
        $pageTitle = $disclosure instanceof \App\Models\AboutPage && filled($disclosure->title)
            ? $disclosure->title
            : 'Transparencia';
    @endphp

    <div class="wrap">
        <div class="pagehead">
            <p class="eyebrow">Acceso a la información</p>
            <h1 id="transparencia-titulo" class="page-title scroll-mt-28">{{ $pageTitle }}</h1>
            <p class="lead">
                Información pública de oficio de la institución, en cumplimiento de la Ley de Transparencia y
                Acceso a la Información Pública.
            </p>
        </div>

        @if ($disclosure instanceof \App\Models\AboutPage && filled($disclosure->content))
            <article class="doc mb-2 max-w-[720px]">
                {!! $disclosure->content !!}
            </article>
        @endif
    </div>

    <div class="listbg">
        <div class="wrap pb-16">
            <div class="sec-head">
                <span class="eyebrow">Documentos</span>
                <h2 id="documentos-titulo" class="scroll-mt-28">Documentos de transparencia</h2>
                <p>Publicaciones oficiales disponibles para su descarga.</p>
            </div>

            @if ($items->isEmpty())
                <div class="max-w-prose py-8">
                    <x-card>
                        <p class="text-fluid-lead font-semibold text-ink-900">Todavía no hay documentos publicados.</p>
                        <p>Los documentos de transparencia aparecerán aquí en cuanto la institución los publique.</p>
                        <x-status-badge variant="info">En preparación</x-status-badge>
                    </x-card>
                </div>
            @else
                <div class="doc-cols">
                    @foreach ($items as $item)
                        <article class="doc">
                            <h3>{{ $item->title }}</h3>

                            @if (filled($item->description))
                                {!! $item->description !!}
                            @endif

                            @if ($item->published_at !== null)
                                <time datetime="{{ $item->published_at->toDateString() }}">Publicado el {{ $item->published_at->format('d/m/Y') }}</time>
                            @endif

                            @if ($item->documentUrl() !== null)
                                <a class="down"
                                   href="{{ $item->documentUrl() }}"
                                   aria-label="Descargar {{ $item->title }} (archivo {{ $item->documentTypeLabel() }})">
                                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M8 2v8m0 0 3-3M8 10 5 7M3 13h10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>Descargar {{ $item->documentTypeLabel() }}
                                </a>
                            @else
                                <x-status-badge variant="neutral">Sin archivo adjunto</x-status-badge>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Advertising slot at the foot of the portal (S8). --}}
        @if ($footBanner instanceof \App\Models\Banner)
            <div class="mt-8">
                @include('partials.zone-banner', ['banner' => $footBanner])
            </div>
        @endif
    </div>
@endsection
