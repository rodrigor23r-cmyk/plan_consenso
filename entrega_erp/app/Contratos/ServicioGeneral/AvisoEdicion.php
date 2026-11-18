<?php

declare(strict_types=1);

// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.

namespace App\Contratos\ServicioGeneral;

abstract readonly class AvisoEdicion
{
    public function __construct(
        public string $edicion,         // 'CUR-BACK-2027-01'
        public string $referencia,      // nuestra cotización: 'COT-2026-0001'
        public string $presupuestoRef,  // su presupuesto: 'PRE-2026-0457'
        public int $grupo,              // 1
        public int $grupos,             // de 1
        public string $fecha,           // 'Y-m-d' en que ocurrió
    ) {}
}
