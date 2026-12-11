<?php

declare(strict_types=1);

namespace App\Services\Bipay;

use Illuminate\Support\Carbon;

/**
 * One pending receipt of the debt query.
 *
 * The service reports amounts as strings and the due date as DDMMYYYY; both are
 * normalized here so the view never parses anything. A field the service did
 * not send stays `null` instead of becoming an invented zero.
 */
final readonly class BipayRecibo
{
    public function __construct(
        public string $recibo,
        public ?Carbon $vencimiento,
        public ?float $monto,
        public ?float $mora,
        public ?float $comision,
        public float $total,
        public string $moneda,
    ) {}

    /**
     * @param array<string, mixed> $datos
     */
    public static function fromArray(array $datos): self
    {
        $monto    = self::numero($datos['Monto'] ?? null);
        $mora     = self::numero($datos['Mora'] ?? null);
        $comision = self::numero($datos['Comision'] ?? null);

        // The service sends the receipt total; when it does not, the total is
        // the sum of its own parts, never a guess.
        $total = self::numero($datos['MontoTotal'] ?? null)
            ?? ($monto ?? 0.0) + ($mora ?? 0.0) + ($comision ?? 0.0);

        return new self(
            recibo: self::texto($datos['Idrecibo'] ?? null) ?? '',
            vencimiento: self::fecha($datos['FechaVencimiento'] ?? null),
            monto: $monto,
            mora: $mora,
            comision: $comision,
            total: $total,
            moneda: self::texto($datos['Currency'] ?? null) ?? '',
        );
    }

    private static function texto(mixed $valor): ?string
    {
        if (! \is_string($valor)) {
            return null;
        }

        $limpio = \trim($valor);

        return $limpio === '' ? null : $limpio;
    }

    private static function numero(mixed $valor): ?float
    {
        if (\is_int($valor) || \is_float($valor)) {
            return (float) $valor;
        }

        if (! \is_string($valor)) {
            return null;
        }

        $limpio = \trim($valor);

        if (\is_numeric($limpio)) {
            return (float) $limpio;
        }

        $limpio = \str_replace(',', '.', $limpio);

        return \is_numeric($limpio) ? (float) $limpio : null;
    }

    /**
     * Due date of the receipt, in the calendar, from the DDMMYYYY of the service.
     */
    private static function fecha(mixed $valor): ?Carbon
    {
        if (! \is_string($valor) || \preg_match('/^\d{8}$/', $valor) !== 1) {
            return null;
        }

        $fecha = Carbon::createFromFormat('!dmY', $valor);

        // Reject dates the calendar does not have (32/02/2025 overflows).
        return $fecha instanceof Carbon && $fecha->format('dmY') === $valor ? $fecha : null;
    }
}
