@extends('layouts.public')

@section('title', 'Inicio')
@section('description', 'Sitio web institucional del SAT Ica: información institucional, noticias, artículos, publicidad, organigrama y transparencia.')

@section('content')
    @php
        /*
         | Placeholder collections (T4 scope). T5 will pass published news and
         | articles here and T8 the "Quiénes somos" content; every section below
         | is already empty-friendly, so nothing has to be restructured later.
         */
        $noticias = [];
        $articulos = [];
    @endphp

    {{-- Hero: the page's only <h1>. --}}
    <section class="bg-brand-900 text-white" aria-labelledby="hero-titulo">
        <div class="mx-auto grid w-full max-w-6xl gap-8 px-gutter py-section lg:grid-cols-2 lg:items-center lg:px-8">
            <div class="flex flex-col gap-4">
                <p class="text-fluid-sm font-semibold uppercase tracking-widest text-accent-200">
                    Superintendencia de Administración Tributaria de Ica
                </p>
                <h1 id="hero-titulo" class="text-fluid-display font-bold text-balance">
                    Administración tributaria transparente al servicio de Ica
                </h1>
                <p class="max-w-prose text-fluid-lead text-brand-100">
                    Información institucional, normativa, noticias y servicios del SAT Ica en un solo lugar,
                    con contenido accesible para todas las personas.
                </p>
                <div class="mt-2 flex flex-wrap gap-3">
                    <x-button-link href="#quienes-somos" variant="secondary">Conoce la institución</x-button-link>
                    <x-button-link href="#noticias" variant="onDark">Últimas noticias</x-button-link>
                </div>
            </div>

            <div class="rounded-2xl border border-white/20 bg-white/5 p-6">
                <h2 class="text-fluid-lead font-semibold">Accesos institucionales</h2>
                <ul class="mt-4 space-y-3 text-fluid-base">
                    <li>
                        <a href="#quienes-somos" class="flex items-start gap-3 rounded-lg p-2 text-white underline-offset-4 hover:bg-white/10 hover:underline">
                            <span class="mt-1 size-2 shrink-0 rounded-full bg-accent-300" aria-hidden="true"></span>
                            <span>Quiénes somos: misión, visión y valores</span>
                        </a>
                    </li>
                    <li>
                        <a href="#noticias" class="flex items-start gap-3 rounded-lg p-2 text-white underline-offset-4 hover:bg-white/10 hover:underline">
                            <span class="mt-1 size-2 shrink-0 rounded-full bg-accent-300" aria-hidden="true"></span>
                            <span>Noticias y comunicados oficiales</span>
                        </a>
                    </li>
                    <li>
                        <a href="#articulos" class="flex items-start gap-3 rounded-lg p-2 text-white underline-offset-4 hover:bg-white/10 hover:underline">
                            <span class="mt-1 size-2 shrink-0 rounded-full bg-accent-300" aria-hidden="true"></span>
                            <span>Artículos y normativa tributaria</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    {{-- Publicidad (S8): weighted rotation for the `header` zone, server side. --}}
    <section id="publicidad" aria-labelledby="publicidad-titulo" class="bg-white">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <x-section-heading id="publicidad-titulo" eyebrow="Campañas" lead="Avisos y campañas institucionales vigentes.">
                Publicidad
            </x-section-heading>

            <div class="mt-8 max-w-3xl">
                @if (isset($bannerPublicidad) && $bannerPublicidad instanceof \App\Models\Banner)
                    @include('partials.zone-banner', ['banner' => $bannerPublicidad])
                @else
                    <x-card as="article" heading="Espacio publicitario">
                        <p>No hay campañas publicitarias activas en este momento.</p>
                        <x-status-badge variant="neutral">Zona de banners</x-status-badge>
                    </x-card>
                @endif
            </div>
        </div>
    </section>

    {{-- Quiénes somos: institutional pillars (content arrives with T8). --}}
    <section id="quienes-somos" aria-labelledby="quienes-somos-titulo" class="bg-white">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <x-section-heading id="quienes-somos-titulo" eyebrow="La institución" lead="Somos la entidad responsable de administrar los tributos municipales de la provincia de Ica.">
                Quiénes Somos
            </x-section-heading>

            <ul class="mt-8 grid gap-6 md:grid-cols-3">
                <li>
                    <x-card as="article" heading="Misión">
                        <p>Contenido institucional pendiente de publicación.</p>
                        <x-status-badge variant="neutral">En preparación</x-status-badge>
                    </x-card>
                </li>
                <li>
                    <x-card as="article" heading="Visión">
                        <p>Contenido institucional pendiente de publicación.</p>
                        <x-status-badge variant="neutral">En preparación</x-status-badge>
                    </x-card>
                </li>
                <li>
                    <x-card as="article" heading="Valores">
                        <p>Contenido institucional pendiente de publicación.</p>
                        <x-status-badge variant="neutral">En preparación</x-status-badge>
                    </x-card>
                </li>
            </ul>
        </div>
    </section>

    {{-- Noticias: rendered with @forelse, so the empty state is the current view. --}}
    <section id="noticias" aria-labelledby="noticias-titulo" class="bg-ink-50">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <x-section-heading id="noticias-titulo" eyebrow="Actualidad" lead="Comunicados, campañas y avisos oficiales de la institución.">
                Noticias
            </x-section-heading>

            <ul class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($noticias as $noticia)
                    <li>
                        <x-card as="article" :heading="data_get($noticia, 'title')">
                            <p>{{ data_get($noticia, 'excerpt', '') }}</p>
                        </x-card>
                    </li>
                @empty
                    <li class="md:col-span-2 lg:col-span-3">
                        <x-card>
                            <p class="text-fluid-lead font-semibold text-ink-900">Todavía no hay noticias publicadas.</p>
                            <p>Las noticias aparecerán aquí en cuanto el equipo institucional las publique.</p>
                            <x-status-badge variant="info">Módulo de noticias en preparación</x-status-badge>
                        </x-card>
                    </li>
                @endforelse
            </ul>
        </div>
    </section>

    {{-- Artículos: same empty-friendly contract as Noticias (T5 fills it). --}}
    <section id="articulos" aria-labelledby="articulos-titulo" class="bg-white">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <x-section-heading id="articulos-titulo" eyebrow="Normativa y análisis" lead="Artículos técnicos, criterios y normativa de interés tributario.">
                Artículos
            </x-section-heading>

            <ul class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($articulos as $articulo)
                    <li>
                        <x-card as="article" :heading="data_get($articulo, 'title')">
                            <p>{{ data_get($articulo, 'excerpt', '') }}</p>
                        </x-card>
                    </li>
                @empty
                    <li class="md:col-span-2 lg:col-span-3">
                        <x-card>
                            <p class="text-fluid-lead font-semibold text-ink-900">Todavía no hay artículos publicados.</p>
                            <p>Este espacio reunirá artículos y normativa tributaria una vez habilitado el módulo.</p>
                            <x-status-badge variant="info">Módulo de artículos en preparación</x-status-badge>
                        </x-card>
                    </li>
                @endforelse
            </ul>
        </div>
    </section>

    {{-- Contacto: address block only; official contact data arrives with T8. --}}
    <section id="contacto" aria-labelledby="contacto-titulo" class="bg-ink-50">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <x-section-heading id="contacto-titulo" eyebrow="Atención al ciudadano" lead="Canales oficiales de atención de la institución.">
                Contacto
            </x-section-heading>

            <div class="mt-8 grid gap-6 md:grid-cols-2">
                <x-card as="section" heading="Sede institucional" :heading-level="3">
                    <address class="not-italic">
                        <span class="block font-semibold text-ink-900">Superintendencia de Administración Tributaria de Ica</span>
                        <span class="block">Ica, Perú</span>
                    </address>
                    <p>Los datos de contacto oficiales se publicarán con el módulo de Quiénes Somos.</p>
                </x-card>

                <x-card as="section" heading="Horario de atención" :heading-level="3">
                    <p>El horario de atención al público se publicará junto con la información institucional.</p>
                    <x-status-badge variant="neutral">En preparación</x-status-badge>
                </x-card>
            </div>
        </div>
    </section>
@endsection
