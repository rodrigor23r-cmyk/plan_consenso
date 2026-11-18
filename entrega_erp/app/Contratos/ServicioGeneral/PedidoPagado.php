<?php

declare(strict_types=1);

// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.

namespace App\Contratos\ServicioGeneral;

/** Cobrado ENTERO (los cobros parciales no se avisan) → formación confirma las plazas. */
final readonly class PedidoPagado
{
    public function __construct(
        public string $origen,
        public string $referencia,      // 'INS-2026-0001'
        public string $pedidoRef,       // 'PED-2026-0101'
        public string $fecha,           // 'Y-m-d H:i:s'
    ) {}
}
