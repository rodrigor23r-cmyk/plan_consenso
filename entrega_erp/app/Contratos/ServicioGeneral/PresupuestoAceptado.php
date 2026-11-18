<?php

declare(strict_types=1);

// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.

namespace App\Contratos\ServicioGeneral;

/** El cliente aceptó → formación crea las ediciones cerradas, una por grupo. */
final readonly class PresupuestoAceptado
{
    public function __construct(
        public string $origen,          // 'formacion'
        public string $referencia,      // 'COT-2026-0001'
        public string $presupuestoRef,  // 'PRE-2026-0457'
        public int $version,            // la aceptada: tiene que ser la última que se mandó
        public string $fecha,           // 'Y-m-d'
    ) {}
}
