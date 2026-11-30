@extends('layouts.public')

@section('title', 'Quiénes Somos')
@section('description', 'Misión, visión, valores, historia y equipo directivo de la Superintendencia de Administración Tributaria de Ica.')

@section('content')
    @php
        /*
         | Public "Quiénes Somos" page (S10) — body markup and classes ported
         | from artboard design/sat-ica-public/02-quienes-somos.html (`.wrap`,
         | `.pagehead`, `.toc`, `.section`, `.grid3`/`.pill-card`, `.team`).
         |
         | Only published rows reach this template (the route applies the
         | `published` scope), so no draft title or body can leak. The sections
         | keep a fixed institutional order and each one is anchorable, which is
         | what makes the in-page table of contents usable without JavaScript.
         |
         | `content` is the only rich field of the module and it is purified on
         | write by App\Rules\SafeInput(allowHtml: true), so it is rendered here
         | as sanitized HTML (S3). The artboard's misión/visión/valores pill
         | cards are static fixture copy, so the DB body keeps the `.section`
         | container instead of inventing cards the data does not describe.
         */
        $availableSections = collect(\App\Models\AboutPage::SECTIONS)
            ->map(static fn (string $label, string $key) => $pages->get($key))
            ->filter(static fn (mixed $page): bool => $page instanceof \App\Models\AboutPage);

        // Artboard member cards show two-letter initials; used as the fallback
        // whenever a published head has no photo.
        $initialsFor = static function (string $name): string {
            $parts = \preg_split('/\s+/u', \trim($name)) ?: [];
            $letters = '';

            if (\count($parts) === 1) {
                $letters = \mb_strtoupper(\mb_substr($parts[0], 0, 2));
            } else {
                foreach (\array_slice($parts, 0, 2) as $part) {
                    $letters .= \mb_strtoupper(\mb_substr($part, 0, 1));
                }
            }

            return $letters !== '' ? $letters : '?';
        };
    @endphp

    <div class="wrap">
        <div class="pagehead">
            <p class="eyebrow">La institución</p>
            <h1 id="quienes-somos-titulo" class="page-title scroll-mt-28">Quiénes Somos</h1>
            <p class="lead">
                Somos la entidad responsable de administrar los tributos municipales de la provincia de Ica.
                Aquí encontrarás nuestra misión, visión, valores, historia y equipo directivo.
            </p>
        </div>

        @if ($availableSections->isEmpty())
            <div class="max-w-prose pb-16">
                <x-card>
                    <p class="text-fluid-lead font-semibold text-ink-900">La información institucional aún no está publicada.</p>
                    <p>Las secciones de misión, visión, valores e historia se mostrarán aquí en cuanto la institución las publique.</p>
                    <x-status-badge variant="neutral">En preparación</x-status-badge>
                </x-card>
            </div>
        @else
            {{-- In-page table of contents: plain anchors, no JavaScript. --}}
            <nav class="toc" aria-labelledby="indice-titulo">
                <h2 id="indice-titulo">Contenido de esta página</h2>
                <ol>
                    @foreach ($availableSections as $key => $section)
                        <li>
                            <a href="#{{ $key }}">{{ $section->title }}</a>
                        </li>
                    @endforeach
                    @if ($heads !== [])
                        <li>
                            <a href="#equipo-directivo">Equipo directivo</a>
                        </li>
                    @endif
                </ol>
            </nav>
        @endif
    </div>

    @if ($availableSections->isNotEmpty())
        <div class="wrap">
            @foreach ($availableSections as $key => $page)
                <section id="{{ $key }}" class="section" aria-labelledby="{{ $key }}-titulo">
                    <p class="eyebrow">Institucional</p>
                    <h2 id="{{ $key }}-titulo" class="scroll-mt-28">{{ $page->title }}</h2>

                    @if (filled($page->excerpt))
                        <p class="sub">{{ $page->excerpt }}</p>
                    @endif

                    @if (filled($page->content))
                        {!! $page->content !!}
                    @endif
                </section>
            @endforeach
        </div>
    @endif

    {{--
        Equipo directivo (S10): published top-level OrgUnit heads only.
        OrgChartService::tree() already hides unpublished units and every
        descendant of an unpublished ancestor. Only the institutional name, the
        position and the optional photo are rendered: contact data and admin
        links stay out of the public document.
    --}}
    <section id="equipo-directivo" class="team" aria-labelledby="equipo-directivo-titulo">
        <div class="wrap">
            <div class="team-head">
                <p class="eyebrow">Equipo</p>
                <h2 id="equipo-directivo-titulo" class="big scroll-mt-28">Equipo directivo</h2>
                <p>Responsables de las unidades de primer nivel de la institución.</p>
            </div>

            @if ($heads === [])
                <div class="max-w-prose pb-16">
                    <x-card>
                        <p class="text-fluid-lead font-semibold text-ink-900">El equipo directivo aún no está publicado.</p>
                        <p>Los cargos y responsables se mostrarán aquí en cuanto la institución los publique.</p>
                        <x-status-badge variant="neutral">En preparación</x-status-badge>
                    </x-card>
                </div>
            @else
                <div class="team-grid">
                    @foreach ($heads as $head)
                        <article class="member">
                            @if (filled($head['photo_url']))
                                <img src="{{ $head['photo_url'] }}"
                                     alt=""
                                     width="64"
                                     height="64"
                                     loading="lazy"
                                     decoding="async"
                                     class="avatar object-cover">
                            @else
                                <span class="avatar" aria-hidden="true">{{ $initialsFor((string) $head['name']) }}</span>
                            @endif

                            <span>
                                <b>{{ $head['name'] }}</b>
                                @if (filled($head['head_title']))
                                    <span>{{ $head['head_title'] }}</span>
                                @endif
                            </span>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
