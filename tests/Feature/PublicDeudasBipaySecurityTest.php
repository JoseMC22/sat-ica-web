<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\AdvancedRateLimit;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\StreamHandler;
use Tests\TestCase;

/**
 * Security regression of the public debt consultation (BiPay).
 *
 * An independent verification found two gaps in the integration, and these are
 * the tests that keep them closed: a payload sent as arrays reached the view and
 * turned into a 500 (it must come back as a Spanish validation message), and the
 * public POST had no rate limit, so every submission cost a call to the
 * provider and a 7-character code plus a contributor name was cheap to
 * enumerate.
 *
 * The remaining cases pin what the verification measured: nothing sensitive in
 * the log or the page, a rejected refresh opens one new session (no loop), and a
 * cached token is renewed only after its four minutes.
 *
 * @internal
 *
 * @small
 */
class PublicDeudasBipaySecurityTest extends TestCase
{
    private const BASE = 'https://bipay.test';

    public function testElLogYLaPaginaNoLlevanTokensNiCredenciales(): void
    {
        $this->configurar();

        $ruta = \storage_path('logs/bipay-security-' . \uniqid('', true) . '.log');
        Log::getLogger()->pushHandler(new StreamHandler($ruta));

        try {
            Http::fake([
                self::BASE . '/api/Bipay/authorize' => Http::response($this->sesion(), 200),
                self::BASE . '/api/Bipay/refresh'   => Http::response($this->sesion('PROBE-ACCESS-2'), 200),
                self::BASE . '/api/Bipay/consult'   => Http::sequence()
                    ->push(['RC' => 3, 'RCDescription' => 'Token vencido'], 200)
                    ->push(['RC' => 9, 'RCDescription' => 'Rechazado'], 200),
            ]);

            $html = (string) $this->consultar()->assertOk()->getContent();
            $log  = (string) \file_get_contents($ruta);

            $this->assertStringContainsString('BiPay rechazó la consulta', $log, 'the failure must be logged');

            foreach (['PROBE-ACCESS-1', 'PROBE-REFRESH-1', 'PROBE-ACCESS-2', 'PROBE-USER', 'PROBE-PASS'] as $secreto) {
                $this->assertStringNotContainsString($secreto, $log, "the log leaks {$secreto}");
                $this->assertStringNotContainsString($secreto, $html, "the page leaks {$secreto}");
            }

            $this->assertStringNotContainsString('bipay.test', $html, 'the provider host must not reach the page');
            $this->assertStringNotContainsString('Token vencido', $html, 'the provider message must not reach the page');
        } finally {
            @\unlink($ruta);
        }
    }

    /**
     * A rejected refresh opens exactly one new session: no loop against the
     * provider.
     */
    public function testUnRefreshRechazadoAbreUnaSolaSesionNueva(): void
    {
        $this->configurar();

        Http::fake([
            self::BASE . '/api/Bipay/authorize' => Http::sequence()
                ->push($this->sesion())
                ->push($this->sesion('PROBE-ACCESS-2', 'PROBE-REFRESH-2')),
            self::BASE . '/api/Bipay/refresh' => Http::response(['RC' => 5, 'RCDescription' => 'refresh invalido'], 200),
            self::BASE . '/api/Bipay/consult' => Http::response($this->deudas(), 200),
        ]);

        $this->consultar()->assertOk();

        $this->travel(5)->minutes();

        $this->consultar()->assertOk()->assertSee('P-1');

        $this->assertSame(2, $this->contar('authorize'), 'one session plus the recovery one');
        $this->assertSame(1, $this->contar('refresh'), 'the refresh is attempted once');
        $this->assertSame(2, $this->contar('consult'), 'one query per submission');
    }

    /**
     * The cached access token is used for its four minutes; only after that the
     * service renews it.
     */
    public function testElTokenSeRenuevaRecienPasadosLosCuatroMinutos(): void
    {
        $this->configurar();

        Http::fake([
            self::BASE . '/api/Bipay/authorize' => Http::response($this->sesion(), 200),
            self::BASE . '/api/Bipay/refresh'   => Http::response($this->sesion('PROBE-ACCESS-2'), 200),
            '*'                                 => Http::response($this->deudas(), 200),
        ]);

        $this->consultar()->assertOk();

        $this->travel(230)->seconds();
        $this->consultar()->assertOk();
        $this->assertSame(0, $this->contar('refresh'), 'before four minutes the token is still fresh');

        $this->travel(11)->seconds();
        $this->consultar()->assertOk();
        $this->assertSame(1, $this->contar('refresh'));
        $this->assertSame(1, $this->contar('authorize'), 'the session is reused, not reopened');
    }

    /**
     * A payload sent as arrays must come back as a Spanish validation message,
     * never as a 500 from the view, and never reach the provider.
     */
    public function testUnPayloadConArraysSeRechazaConMensajeEnEspanol(): void
    {
        $this->configurar();
        Http::fake();

        $anio = (string) \now()->year;

        $casos = [
            ['tipo' => ['02.01'], 'codigo' => '123', 'anio' => $anio],
            ['tipo' => '02.01', 'codigo' => ['123'], 'anio' => $anio],
            ['tipo' => '02.01', 'codigo' => '123', 'anio' => [$anio]],
            ['tipo' => '02.01', 'codigo' => '123', 'anio' => $anio, 'arbitrio' => ['11.01']],
        ];

        foreach ($casos as $datos) {
            $this->followingRedirects()
                ->from('/consulta-deudas')
                ->post('/consulta-deudas', $datos)
                ->assertOk()
                ->assertSee('Revisá los datos de la consulta.');
        }

        Http::assertNothingSent();
    }

    /**
     * The public POST is CSRF protected (the suite runs the middleware) and
     * rate limited: each submission costs a provider call.
     */
    public function testElPostPublicoTieneCsrfYLimiteDeIntentos(): void
    {
        $router     = $this->app->make('router');
        $middleware = $router->gatherRouteMiddleware($router->getRoutes()->getByName('deudas.consultar'));

        $this->assertContains(PreventRequestForgery::class, $middleware);
        $this->assertContains(AdvancedRateLimit::class . ':deudas', $middleware, 'the public POST needs rate limiting');
    }

    private function configurar(): void
    {
        \config([
            'services.bipay.base_url' => self::BASE,
            'services.bipay.username' => 'PROBE-USER',
            'services.bipay.password' => 'PROBE-PASS',
            'services.bipay.party_id' => '0008',
            'services.bipay.timeout'  => 10,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sesion(string $token = 'PROBE-ACCESS-1', ?string $refresh = 'PROBE-REFRESH-1'): array
    {
        return \array_filter(
            ['RC' => 0, 'token' => $token, 'refreshToken' => $refresh],
            static fn ($valor): bool => $valor !== null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function deudas(): array
    {
        return [
            'RC'    => 0,
            'Debts' => [[
                'Idrecibo'         => 'P-1',
                'FechaVencimiento' => '01012025',
                'Monto'            => '10.00',
                'Mora'             => '0.00',
                'Comision'         => '0.00',
                'MontoTotal'       => '10.00',
                'Currency'         => '604',
            ]],
        ];
    }

    private function consultar(): TestResponse
    {
        return $this->post('/consulta-deudas', [
            'tipo'   => '02.01',
            'codigo' => '1037452',
            'anio'   => (string) \now()->year,
        ]);
    }

    private function contar(string $endpoint): int
    {
        return Http::recorded(
            static fn (Request $peticion): bool => \str_ends_with($peticion->url(), '/api/Bipay/' . $endpoint),
        )->count();
    }
}
