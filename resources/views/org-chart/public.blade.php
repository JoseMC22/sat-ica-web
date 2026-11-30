@extends('layouts.public')

@section('title', 'Organigrama')
@section('description', 'Estructura orgánica de la Superintendencia de Administración Tributaria de Ica: unidades, dependencias y responsables.')

@section('content')
    @php
        /*
         | Public organigrama (S9) — body markup and classes ported from
         | artboard design/sat-ica-public/04-organigrama.html (`.wrap`,
         | `.pagehead`, `ul.tree`, `.unit`, `.unit-avatar`, `.children`).
         |
         | Server-rendered from App\Services\OrgChartService::tree(): the array
         | only contains published units whose ancestors are published too, so
         | no unpublished name, photo or contact value can leak through this
         | template. The artboard draws the whole tree, so no JavaScript and no
         | folded disclosure is involved in reading the chart.
         */
    @endphp

    <div class="wrap">
        <div class="pagehead">
            <p class="eyebrow">Estructura orgánica</p>
            <h1 id="organigrama-titulo" class="page-title scroll-mt-28">Organigrama institucional</h1>
            <p class="lead">Unidades y dependencias de la institución, con sus responsables y canales de contacto.</p>
        </div>

        @if ($units === [])
            <div class="max-w-prose pb-16">
                <x-card>
                    <p class="text-fluid-lead font-semibold text-ink-900">El organigrama aún no está publicado.</p>
                    <p>La estructura orgánica se mostrará aquí en cuanto la institución publique sus unidades.</p>
                    <x-status-badge variant="neutral">En preparación</x-status-badge>
                </x-card>
            </div>
        @else
            <ul class="tree pb-16" aria-labelledby="organigrama-titulo">
                @foreach ($units as $unit)
                    @include('org-chart._branch', ['unit' => $unit, 'level' => 1])
                @endforeach
            </ul>
        @endif
    </div>
@endsection
