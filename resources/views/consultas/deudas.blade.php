@extends('layouts.public')

@section('title', 'Consulta de deudas')
@section('description', 'Consultá en línea tus deudas de predial, arbitrios, impuesto vehicular, papeletas y alcabala con el código y el año.')

@section('content')
    @php
        /*
         | Debt consultation for the citizen, taken from artboard
         | design/consulta-deudas/02-asistente-pasos.html (chosen direction B).
         |
         | Three steps: the debt type, the code and the year, and the result. The
         | arbitrios concept only exists for Arbitrios (11.00). The form is the
         | contract with the query API, which is not connected yet: the last step
         | names that state instead of inventing amounts.
         |
         | All behaviour lives in resources/js/deudas.js: the public layout runs a
         | nonce CSP with no inline script.
         */
    @endphp

    <section class="consulta-deudas" data-deudas data-tipo-arbitrios="{{ $tipoArbitrios }}" aria-labelledby="consulta-titulo">
        <div class="wrap">
            <div class="head">
                <p class="eyebrow">Atención al contribuyente</p>
                <h1 id="consulta-titulo">Consulta de deudas</h1>
                <p class="lead">Tres pasos: qué deuda consultás, con qué código y año, y el resultado.</p>
            </div>

            <ol class="steps" aria-label="Pasos de la consulta">
                <li aria-current="step" data-step-label="1"><span class="num">1</span>Tipo de deuda</li>
                <li data-step-label="2"><span class="num">2</span>Datos</li>
                <li data-step-label="3"><span class="num">3</span>Resultado</li>
            </ol>

            {{-- Paso 1 --}}
            <section class="card" data-step="1" aria-labelledby="paso1-h">
                <h2 id="paso1-h">¿Qué deuda querés consultar?</h2>
                <p class="hint">Elegí el tipo. El código del concepto viaja con la consulta.</p>

                <fieldset>
                    <legend class="sr-only">Tipo de deuda</legend>
                    <div class="tipos">
                        @foreach ($tipos as $tipo)
                            <label class="tipo">
                                <input type="radio" name="tipo" value="{{ $tipo['codigo'] }}" @checked($loop->first)>
                                <strong>{{ $tipo['nombre'] }}</strong>
                                <span class="code">{{ $tipo['codigo'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="actions">
                    <button class="btn" type="button" data-next="2">Continuar</button>
                    <span class="note">Paso 1 de 3</span>
                </div>
            </section>

            {{-- Paso 2 --}}
            <section class="card" data-step="2" aria-labelledby="paso2-h" hidden>
                <h2 id="paso2-h">Código y año</h2>
                <p class="hint">El año va del actual a 1998. En arbitrios además se elige el concepto.</p>

                <div class="grid">
                    <div class="field">
                        <label for="codigo">Código</label>
                        <input id="codigo" name="codigo" type="text" class="mono" placeholder="Ej. 1037452"
                               autocomplete="off" aria-describedby="codigo-help">
                        <p class="help" id="codigo-help">El código impreso en tu declaración.</p>
                    </div>

                    <div class="field">
                        <label for="anio">Año</label>
                        <select id="anio" name="anio">
                            @foreach ($anios as $anio)
                                <option @selected($loop->first)>{{ $anio }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field" data-arbitrios hidden>
                        <label for="arbitrio">Concepto de arbitrios</label>
                        <select id="arbitrio" name="arbitrio">
                            @foreach ($conceptos as $concepto)
                                <option value="{{ $concepto['codigo'] }}" @selected($loop->first)>{{ $concepto['nombre'] }} — {{ $concepto['codigo'] }}</option>
                            @endforeach
                        </select>
                        <p class="help">Sólo para Arbitrios (11.00).</p>
                    </div>
                </div>

                <div class="actions">
                    <button class="btn" type="button" data-next="3">Consultar</button>
                    <button class="linkish" type="button" data-back="1">Volver</button>
                    <span class="note">Paso 2 de 3</span>
                </div>
            </section>

            {{-- Paso 3 --}}
            <section class="card" data-step="3" aria-labelledby="paso3-h" hidden>
                <h2 id="paso3-h">Resultado de la consulta</h2>
                <p class="hint">Datos enviados a la consulta.</p>

                <dl class="summary">
                    <div>
                        <dt>Tipo de deuda</dt>
                        <dd data-summary="tipo">—</dd>
                    </div>
                    <div>
                        <dt>Código</dt>
                        <dd data-summary="codigo">—</dd>
                    </div>
                    <div>
                        <dt>Año</dt>
                        <dd data-summary="anio">—</dd>
                    </div>
                    <div data-arbitrios hidden>
                        <dt>Concepto</dt>
                        <dd data-summary="concepto">—</dd>
                    </div>
                </dl>

                <div class="banner" role="status">
                    <strong>La consulta en línea todavía no está habilitada.</strong>
                    El servicio que informa la deuda se está conectando. Mientras tanto, podés consultar tu estado de cuenta en
                    la Sede Central, Av. José Matías Manzanilla Nro 421, Urb. San Miguel, Ica, de lunes a viernes de
                    8:00 a. m. a 4:30 p. m., o escribir a <a href="mailto:sgerencia@satica.gob.pe">sgerencia@satica.gob.pe</a>.
                </div>

                <div class="actions">
                    <button class="btn btn-secondary" type="button" data-back="1">Hacer otra consulta</button>
                </div>
            </section>
        </div>
    </section>
@endsection
