@extends('layouts.public')

@section('title', 'Quiénes Somos')
@section('description', 'Misión, visión, valores, historia y equipo directivo de la Superintendencia de Administración Tributaria de Ica.')

@section('content')
    @php
        /*
         | Public "Quiénes Somos" page (S10).
         |
         | Only published rows reach this template (the route applies the
         | `published` scope), so no draft title or body can leak. The sections
         | keep a fixed institutional order and each one is anchorable, which is
         | what makes the in-page table of contents usable without JavaScript.
         |
         | `content` is the only rich field of the module and it is purified on
         | write by App\Rules\SafeInput(allowHtml: true), so it is rendered here
         | as sanitized HTML (S3).
         */
        $availableSections = collect(\App\Models\AboutPage::SECTIONS)
            ->map(static fn (string $label, string $key) => $pages->get($key))
            ->filter(static fn (mixed $page): bool => $page instanceof \App\Models\AboutPage);
    @endphp

    <section aria-labelledby="quienes-somos-titulo" class="bg-white">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <div class="flex flex-col gap-3">
                <p class="text-fluid-sm font-semibold uppercase tracking-widest text-brand-700">La institución</p>
                <h1 id="quienes-somos-titulo" class="text-fluid-display font-bold text-balance text-ink-900">
                    Quiénes Somos
                </h1>
                <p class="max-w-prose text-fluid-lead text-ink-700">
                    Somos la entidad responsable de administrar los tributos municipales de la provincia de Ica.
                    Aquí encontrarás nuestra misión, visión, valores, historia y equipo directivo.
                </p>
            </div>

            @if ($availableSections->isEmpty())
                <div class="mt-8 max-w-prose">
                    <x-card>
                        <p class="text-fluid-lead font-semibold text-ink-900">La información institucional aún no está publicada.</p>
                        <p>Las secciones de misión, visión, valores e historia se mostrarán aquí en cuanto la institución las publique.</p>
                        <x-status-badge variant="neutral">En preparación</x-status-badge>
                    </x-card>
                </div>
            @else
                {{-- In-page table of contents: plain anchors, no JavaScript. --}}
                <nav aria-labelledby="indice-titulo" class="mt-8 rounded-xl border border-ink-200 bg-ink-50 p-6">
                    <h2 id="indice-titulo" class="text-fluid-lead font-bold text-ink-900">Contenido de esta página</h2>
                    <ol class="mt-4 grid gap-2 sm:grid-cols-2">
                        @foreach ($availableSections as $key => $section)
                            <li>
                                <a href="#{{ $key }}"
                                   class="inline-flex rounded text-fluid-base font-medium text-brand-800 underline-offset-4 hover:underline">
                                    {{ $section->title }}
                                </a>
                            </li>
                        @endforeach
                        @if ($heads !== [])
                            <li>
                                <a href="#equipo-directivo"
                                   class="inline-flex rounded text-fluid-base font-medium text-brand-800 underline-offset-4 hover:underline">
                                    Equipo directivo
                                </a>
                            </li>
                        @endif
                    </ol>
                </nav>
            @endif

            <div class="mt-12 space-y-16">
                @foreach ($availableSections as $key => $page)
                    <section id="{{ $key }}" aria-labelledby="{{ $key }}-titulo" class="scroll-mt-28">
                        <x-section-heading :id="$key . '-titulo'" eyebrow="Institucional" :lead="$page->excerpt">
                            {{ $page->title }}
                        </x-section-heading>

                        @if (filled($page->content))
                            <div class="mt-6 max-w-prose space-y-4 text-fluid-base text-ink-700">
                                {!! $page->content !!}
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        </div>
    </section>

    {{--
        Equipo directivo (S10): published top-level OrgUnit heads only.
        OrgChartService::tree() already hides unpublished units and every
        descendant of an unpublished ancestor. Only the institutional name, the
        position and the optional photo are rendered: contact data and admin
        links stay out of the public document.
    --}}
    <section id="equipo-directivo" aria-labelledby="equipo-directivo-titulo" class="bg-ink-50">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <x-section-heading id="equipo-directivo-titulo" eyebrow="Equipo" lead="Responsables de las unidades de primer nivel de la institución.">
                Equipo directivo
            </x-section-heading>

            @if ($heads === [])
                <div class="mt-8 max-w-prose">
                    <x-card>
                        <p class="text-fluid-lead font-semibold text-ink-900">El equipo directivo aún no está publicado.</p>
                        <p>Los cargos y responsables se mostrarán aquí en cuanto la institución los publique.</p>
                        <x-status-badge variant="neutral">En preparación</x-status-badge>
                    </x-card>
                </div>
            @else
                <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($heads as $head)
                        <li>
                            <x-card as="article" :heading="$head['name']">
                                @if (filled($head['photo_url']))
                                    <img src="{{ $head['photo_url'] }}"
                                         alt=""
                                         width="320"
                                         height="320"
                                         loading="lazy"
                                         decoding="async"
                                         class="size-20 rounded-full border border-ink-200 object-cover">
                                @endif

                                @if (filled($head['head_title']))
                                    <p class="font-semibold text-ink-900">{{ $head['head_title'] }}</p>
                                @endif
                            </x-card>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endsection
