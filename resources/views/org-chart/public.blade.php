@extends('layouts.public')

@section('title', 'Organigrama')
@section('description', 'Estructura orgánica de la Superintendencia de Administración Tributaria de Ica: unidades, dependencias y responsables.')

@section('content')
    @php
        /*
         | Public organigrama (S9).
         |
         | Server-rendered from App\Services\OrgChartService::tree(): the array
         | only contains published units whose ancestors are published too, so
         | no unpublished name, photo or contact value can leak through this
         | template. No JavaScript is involved in reading the chart.
         */
    @endphp

    <section aria-labelledby="organigrama-titulo" class="bg-white">
        <div class="mx-auto w-full max-w-6xl px-gutter py-section lg:px-8">
            <div class="flex flex-col gap-3">
                <p class="text-fluid-sm font-semibold uppercase tracking-widest text-brand-700">Estructura orgánica</p>
                <h1 id="organigrama-titulo" class="text-fluid-display font-bold text-balance text-ink-900">
                    Organigrama institucional
                </h1>
                <p class="max-w-prose text-fluid-lead text-ink-700">
                    Unidades y dependencias de la institución, con sus responsables y canales de contacto.
                </p>
            </div>

            @if ($units === [])
                <div class="mt-8 max-w-prose">
                    <x-card>
                        <p class="text-fluid-lead font-semibold text-ink-900">El organigrama aún no está publicado.</p>
                        <p>La estructura orgánica se mostrará aquí en cuanto la institución publique sus unidades.</p>
                        <x-status-badge variant="neutral">En preparación</x-status-badge>
                    </x-card>
                </div>
            @else
                <ul class="mt-8 space-y-6" aria-labelledby="organigrama-titulo">
                    @foreach ($units as $unit)
                        @include('org-chart._branch', ['unit' => $unit, 'level' => 1])
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endsection
