<?php

declare(strict_types=1);

// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.

namespace App\Contratos\ServicioGeneral;

final readonly class Documento
{
    /**
     * @param list<Linea> $lineas
     */
    public function __construct(
        public string $referencia,          // nuestra: 'COT-2026-0001' | 'INS-2026-0001'
        public int $version,                // sube en cada cambio de una cotización; un pedido es siempre 1
        public Cliente $cliente,
        public array $lineas,
        public string $totalBase,           // suma de importes sin IVA, para cuadrar: "11100.00"
        public ?string $refExterna = null,  // la suya, solo en una nueva versión: 'PRE-2026-0457'
        public string $origen = 'formacion',
    ) {
        $ivaDe = [];
        $suma = 0;
        foreach ($lineas as $linea) {
            $grupo = implode(' > ', $linea->agrupacion);
            $ivaDe[$grupo] ??= $linea->iva;
            if ($ivaDe[$grupo] !== $linea->iva) {
                throw new \InvalidArgumentException(
                    "La agrupación «{$grupo}» mezcla IVA: {$ivaDe[$grupo]} y {$linea->iva}."
                );
            }
            $suma += self::centimos($linea->importe);
        }
        if ($suma !== self::centimos($totalBase)) {
            throw new \InvalidArgumentException("totalBase {$totalBase} no coincide con la suma de las líneas.");
        }
    }

    private static function centimos(string $importe): int
    {
        if (!preg_match('/^(\d+)\.(\d{2})$/D', $importe, $m)) {
            throw new \InvalidArgumentException("Importe «{$importe}» mal formado (se espera 1234.56).");
        }

        return (int) $m[1] * 100 + (int) $m[2];
    }
}
