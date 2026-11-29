@extends('layouts.public')

@section('title', 'Transparencia')
@section('description', 'Portal de transparencia y acceso a la información pública de la Superintendencia de Administración Tributaria de Ica.')

@section('content')
    @php
        /*
         | Public transparency portal (S10, ley de acceso a la información).
         |
         | `$disclosure` is the institutional block editable from the admin
         | module (an about_pages row with the `transparencia` key) and `$items`
         | only contains published transparency items, ordered by publication
         | date. Download links point at the public storage URL of the uploaded
         | document and announce the file type in Spanish. No JavaScript.
         */
    @endphp

    <section aria-labelledby="transparencia-titulo" class="bg-white">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <div class="flex flex-col gap-3">
                <p class="text-fluid-sm font-semibold uppercase tracking-widest text-brand-700">Acceso a la información</p>
                <h1 id="transparencia-titulo" class="text-fluid-display font-bold text-balance text-ink-900">
                    Transparencia
                </h1>
                <p class="max-w-prose text-fluid-lead text-ink-700">
                    Información pública de oficio de la institución, en cumplimiento de la Ley de Transparencia y
                    Acceso a la Información Pública.
                </p>
            </div>

            @if ($disclosure instanceof \App\Models\AboutPage)
                <div class="mt-8 max-w-prose">
                    <x-card as="section" :heading="$disclosure->title" :heading-level="2">
                        @if (filled($disclosure->content))
                            <div class="space-y-4 text-fluid-base text-ink-700">
                                {!! $disclosure->content !!}
                            </div>
                        @endif
                    </x-card>
                </div>
            @endif
        </div>
    </section>

    <section aria-labelledby="documentos-titulo" class="bg-ink-50">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <x-section-heading id="documentos-titulo" eyebrow="Documentos" lead="Publicaciones oficiales disponibles para su descarga.">
                Documentos de transparencia
            </x-section-heading>

            @if ($items->isEmpty())
                <div class="mt-8 max-w-prose">
                    <x-card>
                        <p class="text-fluid-lead font-semibold text-ink-900">Todavía no hay documentos publicados.</p>
                        <p>Los documentos de transparencia aparecerán aquí en cuanto la institución los publique.</p>
                        <x-status-badge variant="info">En preparación</x-status-badge>
                    </x-card>
                </div>
            @else
                <ul class="mt-8 grid gap-6 md:grid-cols-2">
                    @foreach ($items as $item)
                        <li>
                            <x-card as="article" :heading="$item->title">
                                @if (filled($item->description))
                                    {!! $item->description !!}
                                @endif

                                @if ($item->published_at !== null)
                                    <p class="text-fluid-sm text-ink-600">
                                        Publicado el <time datetime="{{ $item->published_at->toDateString() }}">{{ $item->published_at->format('d/m/Y') }}</time>
                                    </p>
                                @endif

                                <x-slot:footer>
                                    @if ($item->documentUrl() !== null)
                                        <a href="{{ $item->documentUrl() }}"
                                           aria-label="Descargar {{ $item->title }} (archivo {{ $item->documentTypeLabel() }})"
                                           class="inline-flex items-center gap-2 rounded-lg border border-brand-700 px-4 py-3 text-fluid-sm font-semibold text-brand-800 hover:bg-brand-50">
                                            Descargar {{ $item->documentTypeLabel() }}
                                        </a>
                                    @else
                                        <x-status-badge variant="neutral">Sin archivo adjunto</x-status-badge>
                                    @endif
                                </x-slot:footer>
                            </x-card>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endsection
