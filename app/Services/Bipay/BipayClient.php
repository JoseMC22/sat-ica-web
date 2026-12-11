<?php

declare(strict_types=1);

namespace App\Services\Bipay;

use App\Exceptions\BipayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client of the BiPay debt query of the institution.
 *
 * Server to server only: the credentials live in the environment (through
 * `config/services.php`) and never reach the browser.
 *
 * Sessions: `authorize` opens one and answers with an access token (five
 * minutes) plus a refresh token. The access token is cached for a shorter time
 * on purpose, so the next query renews it with `refresh` *before* it expires
 * instead of failing. A query the service rejects for an expired token is
 * retried exactly once with a fresh token, never in a loop.
 *
 * Nothing here logs tokens or request bodies: the log carries the service code
 * and the transaction id, which is what an operator needs to ask the provider.
 */
final class BipayClient
{
    private const TOKEN_CACHE_KEY = 'bipay.access-token';

    private const REFRESH_CACHE_KEY = 'bipay.refresh-token';

    private const REQUEST_SEQUENCE_KEY = 'bipay.request-sequence';

    /**
     * The access token lasts five minutes: renew it one minute early.
     */
    private const TOKEN_TTL = 240;

    private const TIMEOUT_POR_DEFECTO = 15;

    /**
     * Receipts pending for one code and year.
     *
     * @param string $serviceId identifier the service knows the debt type by
     *
     * @throws BipayException when the service is not configured, unreachable,
     *                        or refuses the query
     */
    public function consultar(string $serviceId, string $codigo, int $anio): BipayConsulta
    {
        $config = $this->configuracion();

        $respuesta = $this->enviarConsulta($config, $serviceId, $codigo, $anio);

        if ($this->tokenVencido($respuesta)) {
            // The cached token is stale: renew once and repeat the query.
            Cache::forget(self::TOKEN_CACHE_KEY);
            $respuesta = $this->enviarConsulta($config, $serviceId, $codigo, $anio);
        }

        if (! $this->exitosa($respuesta)) {
            Log::warning('BiPay rechazó la consulta de deudas.', [
                'rc'         => $respuesta['RC'] ?? null,
                'request_id' => $respuesta['RequestID'] ?? null,
            ]);

            throw BipayException::noDisponible();
        }

        return BipayConsulta::fromArray($respuesta);
    }

    /**
     * @param array{base_url: string, username: string, password: string, party_id: string, timeout: int} $config
     *
     * @return array<string, mixed>
     */
    private function enviarConsulta(array $config, string $serviceId, string $codigo, int $anio): array
    {
        $ahora = Carbon::now();

        return $this->enviar($config, 'api/Bipay/consult', [
            'RequestID'   => $this->requestId(),
            'RequestTime' => $ahora->format('His'),
            'RequestDate' => $ahora->format('dmY'),
            'POSChannel'  => '01',
            'POSUser'     => '01',
            'PartyId'     => $config['party_id'],
            'ServiceId'   => $serviceId,
            'Codigo'      => $codigo,
            'Anno'        => (string) $anio,
        ], $this->token($config));
    }

    /**
     * Service settings, read on every query so a config change needs no deploy.
     *
     * @throws BipayException when an env value is missing
     *
     * @return array{base_url: string, username: string, password: string, party_id: string, timeout: int}
     */
    private function configuracion(): array
    {
        $base    = \rtrim((string) \config('services.bipay.base_url'), '/');
        $usuario = (string) \config('services.bipay.username');
        $clave   = (string) \config('services.bipay.password');

        if ($base === '' || $usuario === '' || $clave === '') {
            Log::warning('BiPay no está configurado: falta BIPAY_BASE_URL, BIPAY_USERNAME o BIPAY_PASSWORD.');

            throw BipayException::noDisponible();
        }

        $party   = \trim((string) \config('services.bipay.party_id', '0008'));
        $timeout = (int) \config('services.bipay.timeout', self::TIMEOUT_POR_DEFECTO);

        return [
            'base_url' => $base,
            'username' => $usuario,
            'password' => $clave,
            'party_id' => $party !== '' ? $party : '0008',
            'timeout'  => $timeout > 0 ? $timeout : self::TIMEOUT_POR_DEFECTO,
        ];
    }

    /**
     * One POST against the service, with the JSON decoded.
     *
     * @param array{base_url: string, username: string, password: string, party_id: string, timeout: int} $config
     * @param array<string, mixed>                                                                        $cuerpo
     *
     * @return array<string, mixed>
     */
    private function enviar(array $config, string $ruta, array $cuerpo, ?string $token = null): array
    {
        try {
            $peticion = Http::baseUrl($config['base_url'])
                ->timeout($config['timeout'])
                ->connectTimeout(\min(5, $config['timeout']))
                ->acceptJson()
                ->asJson();

            if ($token !== null) {
                $peticion = $peticion->withToken($token);
            }

            $respuesta = $peticion->post($ruta, $cuerpo);
        } catch (ConnectionException) {
            Log::warning('BiPay no respondió.', ['ruta' => $ruta]);

            throw BipayException::noDisponible();
        }

        $datos = $respuesta->json();

        if (! \is_array($datos)) {
            Log::warning('BiPay devolvió una respuesta ilegible.', ['ruta' => $ruta, 'status' => $respuesta->status()]);

            throw BipayException::noDisponible();
        }

        /** @var array<string, mixed> $datos */
        return $datos;
    }

    /**
     * Usable access token: the cached one while it is fresh, a renewed one after.
     *
     * @param array{base_url: string, username: string, password: string, party_id: string, timeout: int} $config
     */
    private function token(array $config): string
    {
        $cacheado = Cache::get(self::TOKEN_CACHE_KEY);

        if (\is_string($cacheado) && $cacheado !== '') {
            return $cacheado;
        }

        return $this->renovarToken($config);
    }

    /**
     * Renew the access token with the refresh token, or open a new session.
     *
     * @param array{base_url: string, username: string, password: string, party_id: string, timeout: int} $config
     */
    private function renovarToken(array $config): string
    {
        $refresco = Cache::get(self::REFRESH_CACHE_KEY);

        if (\is_string($refresco) && $refresco !== '') {
            $respuesta = $this->enviar($config, 'api/Bipay/refresh', ['refreshToken' => $refresco]);
            $nuevo     = $this->tokenDe($respuesta);

            if ($this->exitosa($respuesta) && $nuevo !== null) {
                $this->guardarToken($nuevo, $refresco);

                return $nuevo;
            }

            // The refresh token is not usable either: fall through to a new
            // session instead of retrying the renewal.
            Cache::forget(self::REFRESH_CACHE_KEY);
        }

        $respuesta = $this->enviar($config, 'api/Bipay/authorize', [
            'username' => $config['username'],
            'password' => $config['password'],
        ]);

        $nuevo = $this->tokenDe($respuesta);

        if (! $this->exitosa($respuesta) || $nuevo === null) {
            Log::warning('BiPay rechazó la autorización.', ['rc' => $respuesta['RC'] ?? null]);

            throw BipayException::noDisponible();
        }

        $refresco = $respuesta['refreshToken'] ?? null;
        $this->guardarToken($nuevo, \is_string($refresco) && $refresco !== '' ? $refresco : null);

        return $nuevo;
    }

    private function guardarToken(string $token, ?string $refresco): void
    {
        Cache::put(self::TOKEN_CACHE_KEY, $token, self::TOKEN_TTL);

        if ($refresco !== null) {
            Cache::forever(self::REFRESH_CACHE_KEY, $refresco);
        }
    }

    /**
     * @param array<string, mixed> $respuesta
     */
    private function tokenDe(array $respuesta): ?string
    {
        $token = $respuesta['token'] ?? null;

        return \is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * @param array<string, mixed> $respuesta
     */
    private function exitosa(array $respuesta): bool
    {
        $rc = $respuesta['RC'] ?? null;

        return $rc === 0 || $rc === '0';
    }

    /**
     * The service rejected the query because the access token is no longer valid.
     *
     * @param array<string, mixed> $respuesta
     */
    private function tokenVencido(array $respuesta): bool
    {
        if ($this->exitosa($respuesta)) {
            return false;
        }

        $descripcion = $respuesta['RCDescription'] ?? null;
        $descripcion = \strtolower(\is_scalar($descripcion) ? (string) $descripcion : '');

        return \str_contains($descripcion, 'token')
            || \str_contains($descripcion, 'vencid')
            || \str_contains($descripcion, 'expirad');
    }

    /**
     * `C` plus six digits: unique per transaction, predictable for the provider.
     */
    private function requestId(): string
    {
        $secuencia = (int) Cache::increment(self::REQUEST_SEQUENCE_KEY);

        return 'C' . \str_pad((string) ($secuencia % 1_000_000), 6, '0', \STR_PAD_LEFT);
    }
}
