<?php

declare(strict_types=1);

// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.

namespace App\Contratos\ServicioGeneral;

final readonly class PresupuestoRechazado
{
    public function __construct(
        public string $origen,
        public string $referencia,
        public string $presupuestoRef,
        public int $version,
        public string $fecha,
        public ?string $motivo = null,
    ) {}
}
