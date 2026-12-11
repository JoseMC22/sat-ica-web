<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Debt concepts of the citizen consultation (`/consulta-deudas`).
 *
 * The codes are the contract with the query API that is not connected yet: the
 * form sends the same strings the institution uses in its systems, so this class
 * is the single place to change them.
 */
final class Deudas
{
    /**
     * Identifier the query service understands for each public code.
     *
     * The citizen reads the institutional codes of the form; BiPay knows the
     * same debts as `ServiceId`, and only the papeleta code differs from the
     * published one (12.85 → 12.25, confirmed by the product owner). This is
     * the single place to correct it if the service changes its mind.
     *
     * @var array<string, string>
     */
    private const SERVICE_IDS = [
        '02.01' => '02.01',
        '11.00' => '11.00',
        '25.00' => '00.30',
        '38.00' => '00.38',
        '12.85' => '12.25',
    ];

    /**
     * Every debt type the SAT Ica administers, with the code that identifies it.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public static function tipos(): array
    {
        return [
            ['codigo' => '02.01', 'nombre' => 'Predial'],
            ['codigo' => '11.00', 'nombre' => 'Arbitrios'],
            ['codigo' => '25.00', 'nombre' => 'Impuesto vehicular'],
            ['codigo' => '12.85', 'nombre' => 'Papeleta'],
            ['codigo' => '38.00', 'nombre' => 'Alcabala'],
        ];
    }

    /**
     * Arbitrios is charged by concept: the form asks for the concept only when the
     * chosen type is Arbitrios.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public static function conceptosArbitrios(): array
    {
        return [
            ['codigo' => '11.01', 'nombre' => 'Barrido de calles'],
            ['codigo' => '11.02', 'nombre' => 'Serenazgo'],
            ['codigo' => '11.03', 'nombre' => 'Colector de basura'],
            ['codigo' => '11.04', 'nombre' => 'Parques y jardín'],
        ];
    }

    /**
     * Codes of the five debt types, in form order.
     *
     * @return list<string>
     */
    public static function codigos(): array
    {
        return \array_map(static fn (array $tipo): string => (string) $tipo['codigo'], self::tipos());
    }

    /**
     * Codes of the arbitrios concepts, as published in the form.
     *
     * @return list<string>
     */
    public static function codigosConceptos(): array
    {
        return \array_map(static fn (array $concepto): string => (string) $concepto['codigo'], self::conceptosArbitrios());
    }

    /**
     * `ServiceId` the query service expects for a public code.
     *
     * An unknown code travels unchanged: the caller only passes codes the form
     * already validated against `tipos()`.
     */
    public static function serviceId(string $codigo): string
    {
        return self::SERVICE_IDS[$codigo] ?? $codigo;
    }

    /**
     * Visible name of a public code (the code itself when it is not one of ours).
     */
    public static function nombre(string $codigo): string
    {
        foreach (self::tipos() as $tipo) {
            if ($tipo['codigo'] === $codigo) {
                return $tipo['nombre'];
            }
        }

        return $codigo;
    }

    /**
     * Amount as the citizen reads it, in the currency the service reported.
     *
     * 604 is the sol and 840 the dollar; an unreported currency keeps the plain
     * number so no symbol is invented.
     */
    public static function monto(?float $monto, string $moneda = ''): string
    {
        if ($monto === null) {
            return '—';
        }

        $simbolo = match ($moneda) {
            '604'   => 'S/',
            '840'   => 'US$',
            default => $moneda,
        };

        return \trim($simbolo . ' ' . \number_format($monto, 2, '.', ','));
    }

    /**
     * Code of the type that opens the arbitrios concepts.
     */
    public static function tipoArbitrios(): string
    {
        return '11.00';
    }

    /**
     * Years the citizen can consult: the current one back to 1998, newest first.
     *
     * @return list<int>
     */
    public static function anios(): array
    {
        $actual = (int) Carbon::now()->year;

        return \range($actual, 1998);
    }
}
