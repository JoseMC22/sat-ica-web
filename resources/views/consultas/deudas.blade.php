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
         | arbitrios concept only exists for Arbitrios (11.00) and does not filter
         | the query yet: the service answers every receipt of that debt type.
         |
         | Step 2 is the form that POSTs /consulta-deudas (deudas.consultar), which
         | answers with this same view on step 3: the receipts, the "no debt" state
         | or the failure with the in-person alternative. The server decides the
         | visible step; on the first visit it is step 1.
         |
         | All behaviour lives in resources/js/deudas.js: the public layout runs a
         | nonce CSP with no inline script or style.
         */
        $consulta = $consulta ?? [];
        $paso     = $paso ?? ($errors->any() ? 2 : 1);

        // A field tampered with as an array must not reach the template as one:
        // `old()` would hand an array to the view and the page would answer 500
        // instead of the Spanish validation message.
        $elegido = static function (string $campo, ?string $porDefecto = '') use ($consulta): string {
            $valor = \old($campo, $consulta[$campo] ?? $porDefecto);

            return \is_scalar($valor) ? (string) $valor : (string) $porDefecto;
        };

        $tipoElegido     = $elegido('tipo', $tipos[0]['codigo'] ?? '');
        $codigoElegido   = $elegido('codigo');
        $anioElegido     = $elegido('anio');
        $arbitrioElegido = $elegido('arbitrio', $conceptos[0]['codigo'] ?? '');

        $tipoNombre      = \App\Support\Deudas::nombre($tipoElegido);
        $conceptoElegido = '';

        foreach ($conceptos as $concepto) {
            if ($concepto['codigo'] === $arbitrioElegido) {
                $conceptoElegido = $concepto['nombre'] . ' — ' . $concepto['codigo'];
            }
        }

        $mostrarArbitrios = $tipoElegido === $tipoArbitrios;

        $resultado = $resultado ?? null;
        $error     = $error ?? null;
    @endphp

    <section class="consulta-deudas" data-deudas data-tipo-arbitrios="{{ $tipoArbitrios }}"
             data-step-activo="{{ $paso }}" aria-labelledby="consulta-titulo">
        <div class="wrap">
            <div class="head">
                <p class="eyebrow">Atención al contribuyente</p>
                <h1 id="consulta-titulo">Consulta de deudas</h1>
                <p class="lead">Tres pasos: qué deuda consultás, con qué código y año, y el resultado.</p>
            </div>

            <form method="POST" action="{{ route('deudas.consultar') }}">
                @csrf

                <ol class="steps" aria-label="Pasos de la consulta">
                    <li @if ($paso === 1) aria-current="step" @endif data-step-label="1"><span class="num">1</span>Tipo de deuda</li>
                    <li @class(['done' => $paso > 2]) @if ($paso === 2) aria-current="step" @endif data-step-label="2"><span class="num">2</span>Datos</li>
                    <li @if ($paso === 3) aria-current="step" @endif data-step-label="3"><span class="num">3</span>Resultado</li>
                </ol>

                {{-- Paso 1 --}}
                <section class="card" data-step="1" aria-labelledby="paso1-h" @if ($paso !== 1) hidden @endif>
                    <h2 id="paso1-h">¿Qué deuda querés consultar?</h2>
                    <p class="hint">Elegí el tipo. El código del concepto viaja con la consulta.</p>

                    <fieldset>
                        <legend class="sr-only">Tipo de deuda</legend>
                        <div class="tipos">
                            @foreach ($tipos as $tipo)
                                <label class="tipo">
                                    <input type="radio" name="tipo" value="{{ $tipo['codigo'] }}"
                                           @checked($tipoElegido === $tipo['codigo'])>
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
                <section class="card" data-step="2" aria-labelledby="paso2-h" @if ($paso !== 2) hidden @endif>
                    <h2 id="paso2-h">Código y año</h2>
                    <p class="hint">El año va del actual a 1998. En arbitrios además se elige el concepto.</p>

                    @if ($errors->any())
                        <div class="banner banner-error" role="alert">
                            <strong>Revisá los datos de la consulta.</strong>
                            <ul class="errores">
                                @foreach ($errors->all() as $mensaje)
                                    <li>{{ $mensaje }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid">
                        <div class="field">
                            <label for="codigo">Código</label>
                            <input id="codigo" name="codigo" type="text" class="mono" placeholder="Ej. 1037452"
                                   value="{{ $codigoElegido }}" autocomplete="off" required
                                   minlength="1" maxlength="7" pattern="[A-Za-z0-9]{1,7}"
                                   aria-describedby="codigo-help" @if ($errors->has('codigo')) aria-invalid="true" @endif>
                            <p class="help" id="codigo-help">El código impreso en tu declaración.</p>
                        </div>

                        <div class="field">
                            <label for="anio">Año</label>
                            <select id="anio" name="anio" @if ($errors->has('anio')) aria-invalid="true" @endif>
                                @foreach ($anios as $anio)
                                    <option value="{{ $anio }}" @selected($anioElegido === (string) $anio)>{{ $anio }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field" data-arbitrios{{ $mostrarArbitrios ? '' : ' hidden' }}>
                            <label for="arbitrio">Concepto de arbitrios</label>
                            <select id="arbitrio" name="arbitrio">
                                @foreach ($conceptos as $concepto)
                                    <option value="{{ $concepto['codigo'] }}"
                                            @selected($arbitrioElegido === $concepto['codigo'])>{{ $concepto['nombre'] }} — {{ $concepto['codigo'] }}</option>
                                @endforeach
                            </select>
                            <p class="help">Sólo para Arbitrios (11.00).</p>
                        </div>
                    </div>

                    <p class="note">
                        El concepto todavía no filtra la consulta: se informan todos los recibos de arbitrios del código.
                    </p>

                    <div class="actions">
                        <button class="btn" type="submit">Consultar</button>
                        <button class="linkish" type="button" data-back="1">Volver</button>
                        <span class="note">Paso 2 de 3</span>
                    </div>
                </section>

                {{-- Paso 3 --}}
                <section class="card" data-step="3" aria-labelledby="paso3-h" @if ($paso !== 3) hidden @endif>
                    <h2 id="paso3-h">Resultado de la consulta</h2>
                    <p class="hint">Datos enviados a la consulta.</p>

                    <dl class="summary">
                        <div>
                            <dt>Tipo de deuda</dt>
                            <dd data-summary="tipo">{{ $tipoNombre }} — {{ $tipoElegido }}</dd>
                        </div>
                        <div>
                            <dt>Código</dt>
                            <dd data-summary="codigo">{{ $codigoElegido !== '' ? $codigoElegido : '—' }}</dd>
                        </div>
                        <div>
                            <dt>Año</dt>
                            <dd data-summary="anio">{{ $anioElegido !== '' ? $anioElegido : '—' }}</dd>
                        </div>
                        <div data-arbitrios{{ $mostrarArbitrios ? '' : ' hidden' }}>
                            <dt>Concepto</dt>
                            <dd data-summary="concepto">{{ $conceptoElegido !== '' ? $conceptoElegido : '—' }}</dd>
                        </div>
                    </dl>

                    @if ($error !== null)
                        <div class="banner banner-error" role="alert">
                            <strong>No pudimos completar la consulta.</strong>
                            {{ $error }}
                            Mientras tanto, podés consultar tu estado de cuenta en la Sede Central,
                            Av. José Matías Manzanilla Nro 421, Urb. San Miguel, Ica, de lunes a viernes de
                            8:00 a. m. a 4:30 p. m., o escribir a
                            <a href="mailto:sgerencia@satica.gob.pe">sgerencia@satica.gob.pe</a>.
                        </div>
                    @elseif ($resultado !== null)
                        @if ($resultado->contribuyente !== null)
                            <p class="contribuyente">
                                <span>Contribuyente</span>
                                <strong>{{ $resultado->contribuyente }}</strong>
                            </p>
                        @endif

                        @if ($resultado->sinDeudas())
                            <div class="banner" role="status">
                                <strong>Sin deuda también es un resultado.</strong>
                                El código {{ $codigoElegido }} no registra deuda del año {{ $anioElegido }}
                                a la fecha de la consulta. Un pago de las últimas 24 horas puede no estar reflejado.
                            </div>
                        @else
                            @php
                                $cantidadRecibos = count($resultado->recibos);
                                $etiquetaRecibos = $cantidadRecibos === 1 ? 'recibo pendiente' : 'recibos pendientes';
                            @endphp

                            <p class="pill">
                                <span class="dot" aria-hidden="true"></span>{{ $cantidadRecibos }} {{ $etiquetaRecibos }}
                            </p>

                            <div class="tabla">
                                <table>
                                    <caption>Deuda pendiente informada por el servicio de consulta.</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">Concepto</th>
                                            <th scope="col">Recibo</th>
                                            <th scope="col">Vencimiento</th>
                                            <th scope="col" class="num">Monto</th>
                                            <th scope="col" class="num">Mora</th>
                                            <th scope="col" class="num">Comisión</th>
                                            <th scope="col" class="num">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($resultado->recibos as $recibo)
                                            <tr>
                                                <td>{{ $resultado->servicio ?? $tipoNombre }}</td>
                                                <td class="mono">{{ $recibo->recibo !== '' ? $recibo->recibo : '—' }}</td>
                                                <td>{{ $recibo->vencimiento?->format('d/m/Y') ?? '—' }}</td>
                                                <td class="num">{{ \App\Support\Deudas::monto($recibo->monto, $recibo->moneda) }}</td>
                                                <td class="num">{{ \App\Support\Deudas::monto($recibo->mora, $recibo->moneda) }}</td>
                                                <td class="num">{{ \App\Support\Deudas::monto($recibo->comision, $recibo->moneda) }}</td>
                                                <td class="num">{{ \App\Support\Deudas::monto($recibo->total, $recibo->moneda) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @foreach ($resultado->monedas() as $moneda)
                                <div class="total">
                                    <span>
                                        Total a pagar{{ count($resultado->monedas()) > 1 ? ' (' . ($moneda === '840' ? 'dólares' : 'soles') . ')' : '' }}
                                    </span>
                                    <strong>{{ \App\Support\Deudas::monto($resultado->total($moneda), $moneda) }}</strong>
                                </div>
                            @endforeach
                        @endif
                    @else
                        <p class="note">Completá los datos del paso 2 para ver el resultado de la consulta.</p>
                    @endif

                    <div class="actions">
                        <button class="btn btn-secondary" type="button" data-back="1">Hacer otra consulta</button>
                    </div>
                </section>
            </form>
        </div>
    </section>
@endsection
