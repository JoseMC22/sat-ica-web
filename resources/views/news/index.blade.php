@extends('layouts.public')

@section('title', 'Noticias')
@section('description', 'Noticias, comunicados y avisos oficiales de la Superintendencia de Administración Tributaria de Ica.')

@section('content')
    @php
        /*
         | Public news index, markup and classes taken verbatim from artboard
         | 08-noticias-index (.wrap > .pagehead, .newsgrid > .newscard, .pages).
         | Server-rendered pagination only: no JavaScript, deterministic order
         | (newest first) and the same published-only contract as the rest of
         | the site.
         */
    @endphp
    <div class="wrap pagehead">
        <p class="eyebrow">Actualidad</p>
        <h1 id="noticias-titulo" class="page-title">Noticias</h1>
        <p class="lead">Comunicados, campañas y avisos oficiales de la institución, del más reciente al más antiguo.</p>
    </div>

    <div class="wrap">
        <div class="news-layout">
            <div>
                @if ($articles->isEmpty())
                    <div class="pb-[72px]">
                        <x-card>
                            <p class="text-fluid-lead font-semibold text-ink-900">Todavía no hay noticias publicadas.</p>
                            <p>Las noticias aparecerán aquí en cuanto el equipo institucional las publique.</p>
                            <x-status-badge variant="info">Sin noticias por ahora</x-status-badge>
                        </x-card>
                    </div>
                @else
                    <div class="newsgrid"
                         aria-label="Listado de noticias, página {{ $articles->currentPage() }} de {{ $articles->lastPage() }}">
                        @foreach ($articles as $article)
                            @include('partials.news-card', ['article' => $article, 'headingLevel' => 2])
                        @endforeach
                    </div>

                    <x-public-pagination :articles="$articles" />
                @endif
            </div>

            {{-- Advertising slot of the zone that rides along with the listing
                 (S8). The aside only exists when the zone has an active banner,
                 and it also shows while the listing is empty. --}}
            @if ($sidebarBanner instanceof \App\Models\Banner)
                <aside class="news-aside" aria-label="Publicidad institucional">
                    @include('partials.zone-banner', ['banner' => $sidebarBanner])
                </aside>
            @endif
        </div>
    </div>
@endsection
