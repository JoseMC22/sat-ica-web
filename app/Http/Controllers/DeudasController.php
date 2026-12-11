<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\BipayException;
use App\Services\Bipay\BipayClient;
use App\Support\Deudas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public debt consultation (`/consulta-deudas`), from artboard
 * design/consulta-deudas/02-asistente-pasos.html (chosen direction B).
 *
 * The get side renders the three-step assistant; the post side validates the
 * citizen data and asks the BiPay service through App\Services\Bipay. The
 * service is never called with unvalidated input, and the answer — receipts, no
 * debts, or a failure — always renders the same view on step 3, so the citizen
 * never loses the data and the form that produced the query.
 *
 * The arbitrios concept stays in the form but is not sent: the service answers
 * all the receipts of ServiceId 11.00.
 *
 * Every message the citizen can read is Spanish; the code, not the token, is
 * what travels to the client.
 */
final class DeudasController extends Controller
{
    public function __construct(private readonly BipayClient $bipay) {}

    public function index(): View
    {
        return $this->vista();
    }

    public function consultar(Request $request): View
    {
        $datos = $request->validate([
            'tipo'     => ['required', 'string', Rule::in(Deudas::codigos())],
            'codigo'   => ['required', 'string', 'min:1', 'max:7', 'regex:/^[A-Za-z0-9]+$/'],
            'anio'     => ['required', 'integer', 'min:1998', 'max:' . (int) \now()->year],
            'arbitrio' => ['nullable', 'string', Rule::in(Deudas::codigosConceptos())],
        ], [
            'tipo.required'   => 'Elegí uno de los tipos de deuda de la lista.',
            'tipo.in'         => 'Elegí uno de los tipos de deuda de la lista.',
            'codigo.required' => 'Ingresá el código de la deuda.',
            'codigo.string'   => 'El código tiene entre 1 y 7 caracteres alfanuméricos.',
            'codigo.min'      => 'El código tiene entre 1 y 7 caracteres alfanuméricos.',
            'codigo.max'      => 'El código tiene entre 1 y 7 caracteres alfanuméricos.',
            'codigo.regex'    => 'El código tiene entre 1 y 7 caracteres alfanuméricos, sin espacios ni guiones.',
            'anio.required'   => 'Elegí el año de la deuda.',
            'anio.integer'    => 'Elegí el año de la deuda.',
            'anio.min'        => 'El año tiene que estar entre 1998 y ' . (int) \now()->year . '.',
            'anio.max'        => 'El año tiene que estar entre 1998 y ' . (int) \now()->year . '.',
            'arbitrio.in'     => 'Elegí uno de los conceptos de arbitrios de la lista.',
        ]);

        $consulta = [
            'tipo'     => (string) $datos['tipo'],
            'codigo'   => \trim((string) $datos['codigo']),
            'anio'     => (int) $datos['anio'],
            'arbitrio' => isset($datos['arbitrio']) ? (string) $datos['arbitrio'] : '',
        ];

        try {
            $resultado = $this->bipay->consultar(
                Deudas::serviceId($consulta['tipo']),
                $consulta['codigo'],
                $consulta['anio'],
            );
        } catch (BipayException $error) {
            return $this->vista([
                'paso'     => 3,
                'consulta' => $consulta,
                'error'    => $error->getMessage(),
            ]);
        }

        return $this->vista([
            'paso'      => 3,
            'consulta'  => $consulta,
            'resultado' => $resultado,
        ]);
    }

    /**
     * The consultation view with the data every state needs.
     *
     * `paso` is only passed when the server decides it (a query was answered);
     * the GET side lets the view fall back to the step the session implies.
     *
     * @param array<string, mixed> $extra
     */
    private function vista(array $extra = []): View
    {
        return \view('consultas.deudas', $extra + [
            'tipos'         => Deudas::tipos(),
            'conceptos'     => Deudas::conceptosArbitrios(),
            'anios'         => Deudas::anios(),
            'tipoArbitrios' => Deudas::tipoArbitrios(),
        ]);
    }
}
