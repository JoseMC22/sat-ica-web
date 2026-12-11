<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Real debt query of the public consultation (`POST /consulta-deudas`).
 *
 * The screen now asks the BiPay service of the institution. The API is never
 * reached for real: every exchange is faked, so these checks pin the contract
 * the institution promised the citizen — the mapped `ServiceId`, the payload
 * shape, the token lifecycle, and the three states of step 3 (debts, no debts,
 * failure with the in-person alternative) — plus the promise that neither the
 * credentials nor the tokens ever reach the page.
 *
 * @internal
 *
 * @small
 */
class PublicDeudasConsultaTest extends TestCase
{
    private const BASE = 'https://bipay.test';

    private const CODIGO = '1037452';

    public function testLaConsultaMuestraLosRecibosDelContribuyenteYSuTotal(): void
    {
        $this->configurarServicio();
        $this->fakeBipay($this->respuestaConDeudas());

        $this->consultar()->assertOk()
            ->assertSee('María Quispe Ramos')
            ->assertSee('Impuesto predial')
            ->assertSee('REC-0001')
            ->assertSee('REC-0002')
            ->assertSee('15/03/2025')
            ->assertSee('15/06/2025')
            ->assertSee('S/ 148.60')
            ->assertSee('S/ 9.30')
            ->assertSee('S/ 2.00')
            ->assertSee('S/ 157.90')
            ->assertSee('S/ 156.70')
            ->assertSee('S/ 314.60')
            ->assertSee('2 recibos pendientes');

        Http::assertSent(static function (Request $request): bool {
            if (! \str_ends_with($request->url(), '/api/Bipay/consult')) {
                return false;
            }

            $cuerpo = (array) $request->data();

            return ($cuerpo['ServiceId'] ?? null) === '02.01'
                && ($cuerpo['Codigo'] ?? null) === self::CODIGO
                && ($cuerpo['Anno'] ?? null) === (string) \now()->year
                && ($cuerpo['POSChannel'] ?? null) === '01'
                && ($cuerpo['POSUser'] ?? null) === '01'
                && ($cuerpo['PartyId'] ?? null) === '0008'
                && \preg_match('/^C\d{6}$/', (string) ($cuerpo['RequestID'] ?? '')) === 1
                && \preg_match('/^\d{8}$/', (string) ($cuerpo['RequestDate'] ?? '')) === 1
                && \preg_match('/^\d{6}$/', (string) ($cuerpo['RequestTime'] ?? '')) === 1
                && $request->hasHeader('Authorization', 'Bearer token-de-acceso');
        });
    }

    /**
     * The five public codes keep travelling with the citizen, but the API knows
     * them under another `ServiceId`: the mapping is a single constant.
     */
    public function testCadaTipoViajarConSuServiceIdYElConceptoNoFiltraLaConsulta(): void
    {
        $this->configurarServicio();
        $this->fakeBipay($this->respuestaConDeudas());

        $esperados = [
            '02.01' => '02.01',
            '11.00' => '11.00',
            '25.00' => '00.30',
            '38.00' => '00.38',
            '12.85' => '12.25',
        ];

        foreach (\array_keys($esperados) as $tipo) {
            $this->consultar(['tipo' => $tipo, 'arbitrio' => '11.03'])->assertOk();
        }

        $enviados = Http::recorded(static fn (Request $request): bool => \str_ends_with($request->url(), '/api/Bipay/consult'))
            ->map(static fn (array $par): mixed => ((array) $par[0]->data())['ServiceId'] ?? null)
            ->values()
            ->all();

        $this->assertSame(\array_values($esperados), $enviados);

        // The arbitrios concept stays in the form but is not part of the query.
        Http::assertNotSent(static function (Request $request): bool {
            $cuerpo = (array) $request->data();

            return \array_key_exists('arbitrio', $cuerpo)
                || \array_key_exists('Concepto', $cuerpo)
                || \array_key_exists('Arbitrio', $cuerpo);
        });

        $this->get('/consulta-deudas')->assertOk()
            ->assertSee('El concepto todavía no filtra la consulta');
    }

    public function testLaConsultaSinDeudasLoDiceSinInventarMontos(): void
    {
        $this->configurarServicio();
        $this->fakeBipay([
            'RC'            => 0,
            'RCDescription' => 'Sin registros',
            'ServiceId'     => '02.01',
            'ServiceName'   => 'Impuesto predial',
            'CustomerName'  => 'María Quispe Ramos',
            'Debts'         => [],
        ]);

        $html = $this->consultar()->assertOk()
            ->assertSee('Sin deuda también es un resultado.')
            ->assertDontSee('Total a pagar')
            ->getContent();

        $this->assertStringNotContainsString('S/', (string) $html, 'a consult without debts must not show an amount');
    }

    public function testLosRecibosEnDolaresSeMuestranEnDolares(): void
    {
        $this->configurarServicio();
        $this->fakeBipay($this->respuestaConDeudas([
            ['DebtId' => 9, 'Idrecibo' => 'REC-USD', 'FechaVencimiento' => '01012025', 'Monto' => '100.00', 'Mora' => '0.00', 'Comision' => '0.00', 'MontoTotal' => '100.00', 'Currency' => '840'],
        ]));

        $this->consultar()->assertOk()
            ->assertSee('US$ 100.00')
            ->assertDontSee('S/ 100.00');
    }

    public function testElResumenConservaElConceptoDeArbitriosElegido(): void
    {
        $this->configurarServicio();
        $this->fakeBipay($this->respuestaConDeudas());

        $this->consultar(['tipo' => '11.00', 'arbitrio' => '11.03'])->assertOk()
            ->assertSee('Arbitrios — 11.00')
            ->assertSee('Colector de basura — 11.03');
    }

    public function testElServicioQueRechazaLaConsultaMuestraUnMensajeEnEspanolYLaAlternativaPresencial(): void
    {
        $this->configurarServicio();
        $this->fakeBipay(['RC' => 9, 'RCDescription' => 'No se encontro informacion del contribuyente']);

        $this->consultar()->assertOk()
            ->assertSee('No pudimos completar la consulta')
            ->assertSee('Sede Central')
            ->assertSee('sgerencia@satica.gob.pe')
            ->assertDontSee('No se encontro informacion del contribuyente')
            ->assertDontSee('Total a pagar');
    }

    public function testUnFalloDeRedMuestraElMismoMensajeSinFiltrarDetallesTecnicos(): void
    {
        $this->configurarServicio();
        Http::fake([self::BASE . '/*' => Http::failedConnection()]);

        $this->consultar()->assertOk()
            ->assertSee('No pudimos completar la consulta')
            ->assertSee('Sede Central')
            ->assertDontSee('cURL')
            ->assertDontSee('Connection');
    }

    public function testElServicioSinConfigurarNoLlamaALaApiYMuestraLaAlternativa(): void
    {
        $this->configurarServicio(null);
        Http::fake();

        $this->consultar()->assertOk()
            ->assertSee('No pudimos completar la consulta')
            ->assertSee('Sede Central');

        Http::assertNothingSent();
    }

    /**
     * The access token lasts five minutes: the client renews it with the
     * refresh token before it expires instead of asking for a new session.
     */
    public function testElTokenSeRenuevaConElRefreshTokenAntesDeVencer(): void
    {
        $this->configurarServicio();
        $this->fakeBipay($this->respuestaConDeudas());

        $this->consultar()->assertOk();
        $this->consultar()->assertOk();

        // Still inside the five minutes: one session, no renewal.
        $this->assertSame(1, $this->contar('authorize'));
        $this->assertSame(0, $this->contar('refresh'));

        $this->travel(5)->minutes();

        $this->consultar()->assertOk();

        $this->assertSame(1, $this->contar('authorize'), 'the session must not be opened again');
        $this->assertSame(1, $this->contar('refresh'), 'the expired access token must be renewed');
    }

    public function testUnTokenVencidoSeReintentaUnaSolaVez(): void
    {
        $this->configurarServicio();
        $this->fakeBipayConTokenVencido();

        $this->consultar()->assertOk()
            ->assertSee('María Quispe Ramos')
            ->assertSee('S/ 314.60');

        $this->assertSame(1, $this->contar('authorize'));
        $this->assertSame(1, $this->contar('refresh'));
        $this->assertSame(2, $this->contar('consult'));
    }

    public function testUnTokenVencidoPersistenteNoEntraEnBucle(): void
    {
        $this->configurarServicio();
        Http::fake([
            self::BASE . '/api/Bipay/authorize' => Http::response($this->respuestaAutorizacion(), 200),
            self::BASE . '/api/Bipay/refresh'   => Http::response($this->respuestaRefresco(), 200),
            self::BASE . '/api/Bipay/consult'   => Http::response(['RC' => 3, 'RCDescription' => 'Token vencido'], 200),
        ]);

        $this->consultar()->assertOk()
            ->assertSee('No pudimos completar la consulta');

        $this->assertSame(2, $this->contar('consult'), 'the query is retried exactly once');
    }

    public function testLaValidacionRechazaLosDatosInvalidosSinLlamarALaApi(): void
    {
        $this->configurarServicio();
        Http::fake();

        $this->followingRedirects()
            ->from('/consulta-deudas')
            ->post('/consulta-deudas', ['tipo' => '99.99', 'codigo' => 'ABC-1234', 'anio' => '1997'])
            ->assertOk()
            ->assertSee('Elegí uno de los tipos de deuda de la lista.')
            ->assertSee('El código tiene entre 1 y 7 caracteres alfanuméricos, sin espacios ni guiones.')
            ->assertSee('data-step-activo="2"', false);

        Http::assertNothingSent();

        $this->followingRedirects()
            ->from('/consulta-deudas')
            ->post('/consulta-deudas', ['tipo' => '02.01', 'codigo' => '', 'anio' => (string) (\now()->year + 1)])
            ->assertOk()
            ->assertSee('Ingresá el código de la deuda.')
            ->assertSee('El año tiene que estar entre 1998 y ' . (int) \now()->year . '.')
            ->assertSee('data-step-activo="2"', false);

        Http::assertNothingSent();
    }

    public function testNiLasCredencialesNiLosTokensLleganAlContribuyente(): void
    {
        $this->configurarServicio();
        $this->fakeBipay($this->respuestaConDeudas());

        $this->consultar()->assertOk()
            ->assertDontSee('usuario-bipay')
            ->assertDontSee('clave-bipay')
            ->assertDontSee('token-de-acceso')
            ->assertDontSee('token-de-refresco');

        $this->travel(5)->minutes();

        $this->consultar()->assertOk()
            ->assertDontSee('usuario-bipay')
            ->assertDontSee('clave-bipay')
            ->assertDontSee('token-de-acceso')
            ->assertDontSee('token-de-refresco')
            ->assertDontSee('token-renovado');
    }

    /**
     * Point the client at the fake API with throwaway credentials.
     */
    private function configurarServicio(?string $base = self::BASE): void
    {
        \config([
            'services.bipay.base_url' => $base,
            'services.bipay.username' => 'usuario-bipay',
            'services.bipay.password' => 'clave-bipay',
            'services.bipay.party_id' => '0008',
            'services.bipay.timeout'  => 10,
        ]);
    }

    /**
     * @param array<string, mixed> $consulta
     */
    private function fakeBipay(array $consulta): void
    {
        Http::fake([
            self::BASE . '/api/Bipay/authorize' => Http::response($this->respuestaAutorizacion(), 200),
            self::BASE . '/api/Bipay/refresh'   => Http::response($this->respuestaRefresco(), 200),
            self::BASE . '/api/Bipay/consult'   => Http::response($consulta, 200),
        ]);
    }

    private function fakeBipayConTokenVencido(): void
    {
        Http::fake([
            self::BASE . '/api/Bipay/authorize' => Http::response($this->respuestaAutorizacion(), 200),
            self::BASE . '/api/Bipay/refresh'   => Http::response($this->respuestaRefresco(), 200),
            self::BASE . '/api/Bipay/consult'   => Http::sequence()
                ->push(['RC' => 3, 'RCDescription' => 'Token vencido'], 200)
                ->push($this->respuestaConDeudas(), 200),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function respuestaAutorizacion(): array
    {
        return [
            'RC'            => 0,
            'RCDescription' => 'OK',
            'token'         => 'token-de-acceso',
            'refreshToken'  => 'token-de-refresco',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function respuestaRefresco(): array
    {
        return [
            'RC'            => 0,
            'RCDescription' => 'OK',
            'token'         => 'token-renovado',
        ];
    }

    /**
     * @param list<array<string, mixed>>|null $recibos
     *
     * @return array<string, mixed>
     */
    private function respuestaConDeudas(?array $recibos = null): array
    {
        return [
            'RC'            => 0,
            'RCDescription' => 'Transaccion exitosa',
            'RequestID'     => 'C000001',
            'TransactionID' => 'T-000001',
            'PartyName'     => 'SAT Ica',
            'ServiceId'     => '02.01',
            'ServiceName'   => 'Impuesto predial',
            'CustomerName'  => 'María Quispe Ramos',
            'Debts'         => $recibos ?? [
                ['DebtId' => 1, 'Idrecibo' => 'REC-0001', 'FechaVencimiento' => '15032025', 'Monto' => '148.60', 'Mora' => '9.30', 'Comision' => '0.00', 'MontoTotal' => '157.90', 'Currency' => '604'],
                ['DebtId' => 2, 'Idrecibo' => 'REC-0002', 'FechaVencimiento' => '15062025', 'Monto' => '148.60', 'Mora' => '6.10', 'Comision' => '2.00', 'MontoTotal' => '156.70', 'Currency' => '604'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function consultar(array $datos = []): TestResponse
    {
        return $this->post('/consulta-deudas', $datos + [
            'tipo'   => '02.01',
            'codigo' => self::CODIGO,
            'anio'   => (string) \now()->year,
        ]);
    }

    /**
     * Calls sent to one endpoint of the fake API.
     */
    private function contar(string $endpoint): int
    {
        return Http::recorded(static fn (Request $request): bool => \str_ends_with($request->url(), '/api/Bipay/' . $endpoint))->count();
    }
}
