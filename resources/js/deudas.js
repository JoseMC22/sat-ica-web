/*
|--------------------------------------------------------------------------
| SAT Ica — debt consultation (design/consulta-deudas/02-asistente-pasos.html)
|--------------------------------------------------------------------------
|
| Ports the artboard's behaviour to the bundled script: the public layout runs a
| nonce CSP with no inline script, so nothing here lives in the Blade.
|
| The form is the contract with the query endpoint: step 2 POSTs
| /consulta-deudas and the server renders step 3 with the receipts, the "no
| debt" state or the failure. The summary echoes what the citizen typed, so the
| server-rendered result and the interactive flow always agree.
|
*/

/**
 * Stepper of the debt consultation, plus the arbitrios concept that only exists
 * for that debt type. Does nothing on pages without the consultation.
 */
export function initDeudas() {
    const root = document.querySelector('[data-deudas]');

    if (root === null) {
        return;
    }

    const arbitrios = root.getAttribute('data-tipo-arbitrios');
    const pasoInicial = Number(root.getAttribute('data-step-activo') ?? '1');
    const steps = Array.from(root.querySelectorAll('[data-step]'));
    const labels = Array.from(root.querySelectorAll('[data-step-label]'));
    const tipos = Array.from(root.querySelectorAll('input[name="tipo"]'));
    const bloquesArbitrios = Array.from(root.querySelectorAll('[data-arbitrios]'));

    const codigo = root.querySelector('#codigo');
    const anio = root.querySelector('#anio');
    const concepto = root.querySelector('#arbitrio');

    const resumen = {
        tipo: root.querySelector('[data-summary="tipo"]'),
        codigo: root.querySelector('[data-summary="codigo"]'),
        anio: root.querySelector('[data-summary="anio"]'),
        concepto: root.querySelector('[data-summary="concepto"]'),
    };

    /**
     * Chosen debt type, with its label, read from the radio cards.
     *
     * @returns {{codigo: string, nombre: string}}
     */
    const tipoElegido = () => {
        const elegido = tipos.find((tipo) => tipo.checked) ?? tipos[0];

        return {
            codigo: elegido.value,
            nombre: elegido.closest('.tipo')?.querySelector('strong')?.textContent?.trim() ?? elegido.value,
        };
    };

    /**
     * The arbitrios concept only makes sense for Arbitrios (11.00).
     */
    const syncArbitrios = () => {
        const esArbitrios = tipoElegido().codigo === arbitrios;

        bloquesArbitrios.forEach((bloque) => {
            bloque.hidden = !esArbitrios;
        });
    };

    /**
     * Show one step, mark the progress list and echo the data in the last step.
     *
     * @param {number} paso
     * @param {boolean} desplazar
     */
    const irA = (paso, desplazar = true) => {
        steps.forEach((seccion) => {
            seccion.hidden = Number(seccion.getAttribute('data-step')) !== paso;
        });

        labels.forEach((etiqueta) => {
            const numero = Number(etiqueta.getAttribute('data-step-label'));

            if (numero === paso) {
                etiqueta.setAttribute('aria-current', 'step');
            } else {
                etiqueta.removeAttribute('aria-current');
            }

            etiqueta.classList.toggle('done', numero < paso);
        });

        if (paso === 3) {
            const tipo = tipoElegido();

            if (resumen.tipo !== null) {
                resumen.tipo.textContent = `${tipo.nombre} — ${tipo.codigo}`;
            }

            if (resumen.codigo !== null) {
                resumen.codigo.textContent = codigo?.value?.trim() || '—';
            }

            if (resumen.anio !== null) {
                resumen.anio.textContent = anio?.value ?? '—';
            }

            if (resumen.concepto !== null) {
                resumen.concepto.textContent = concepto?.selectedOptions?.[0]?.textContent?.trim() ?? '—';
            }
        }

        if (!desplazar) {
            return;
        }

        const destino = root.querySelector('.head') ?? root;

        destino.scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            block: 'start',
        });
    };

    tipos.forEach((tipo) => tipo.addEventListener('change', syncArbitrios));

    root.addEventListener('click', (evento) => {
        const siguiente = evento.target.closest('[data-next]');
        const anterior = evento.target.closest('[data-back]');

        if (siguiente !== null) {
            irA(Number(siguiente.getAttribute('data-next')));
        }

        if (anterior !== null) {
            irA(Number(anterior.getAttribute('data-back')));
        }
    });

    // Enter advances on step 1; on step 2 it sends the form, which is what the
    // citizen expects from the only screen with an open query.
    root.querySelectorAll('input, select').forEach((campo) => {
        campo.addEventListener('keydown', (evento) => {
            if (evento.key !== 'Enter') {
                return;
            }

            const visible = Number(
                steps.find((seccion) => !seccion.hidden)?.getAttribute('data-step') ?? 1,
            );

            if (visible === 2) {
                return;
            }

            evento.preventDefault();

            irA(visible === 1 ? 2 : visible);
        });
    });

    // The server decides the visible step (a validation error keeps step 2, an
    // answered query opens step 3); the script starts from that decision.
    const inicio = pasoInicial >= 1 && pasoInicial <= 3 ? pasoInicial : 1;

    syncArbitrios();
    irA(inicio, false);
}
