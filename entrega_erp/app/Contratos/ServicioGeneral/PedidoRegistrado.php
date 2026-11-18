<?php

declare(strict_types=1);

// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.

namespace App\Contratos\ServicioGeneral;

final readonly class PedidoRegistrado
{
    public function __construct(
        public string $pedidoRef,   // 'PED-2026-0101'
        public int $empresaId,      // quien paga (nueva fila si era un particular sin ficha)
    ) {}
}
