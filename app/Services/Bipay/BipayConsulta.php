<?php

declare(strict_types=1);

namespace App\Services\Bipay;

/**
 * Answer of the debt query for one code and one year.
 *
 * `RC = 0` with an empty list of receipts is a valid answer ("no debt"), which
 * is why this object exists instead of a raw array: the view can tell the two
 * outcomes apart without re-reading the service payload.
 */
final readonly class BipayConsulta
{
    /**
     * @param list<BipayRecibo> $recibos
     */
    public function __construct(
        public ?string $contribuyente,
        public ?string $servicio,
        public array $recibos,
    ) {}

    /**
     * @param array<string, mixed> $datos
     */
    public static function fromArray(array $datos): self
    {
        $filas   = $datos['Debts'] ?? [];
        $recibos = [];

        foreach (\is_array($filas) ? $filas : [] as $fila) {
            if (\is_array($fila)) {
                $recibos[] = BipayRecibo::fromArray($fila);
            }
        }

        return new self(
            contribuyente: self::texto($datos['CustomerName'] ?? null),
            servicio: self::texto($datos['ServiceName'] ?? null),
            recibos: $recibos,
        );
    }

    public function sinDeudas(): bool
    {
        return $this->recibos === [];
    }

    /**
     * Currencies with at least one receipt, in the order the service sent them.
     *
     * @return list<string>
     */
    public function monedas(): array
    {
        $monedas = [];

        foreach ($this->recibos as $recibo) {
            $monedas[$recibo->moneda] = true;
        }

        return \array_keys($monedas);
    }

    /**
     * Total of the receipts charged in one currency.
     */
    public function total(string $moneda): float
    {
        $total = 0.0;

        foreach ($this->recibos as $recibo) {
            if ($recibo->moneda === $moneda) {
                $total += $recibo->total;
            }
        }

        return $total;
    }

    private static function texto(mixed $valor): ?string
    {
        if (! \is_string($valor)) {
            return null;
        }

        $limpio = \trim($valor);

        return $limpio === '' ? null : $limpio;
    }
}
