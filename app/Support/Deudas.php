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
