<?php

namespace Tests\Feature;

use App\Contratos\ServicioGeneral\PedidoPagado;
use App\Contratos\ServicioGeneral\PresupuestoAceptado;
use App\Verificacion\ErpFalso;

/**
 * SOLO PARA VERIFICAR EL SIMULADOR en una copia del ERP (no se entrega).
 * Rellena los tres métodos de ContratoFormacionTest usando ErpFalso: así las 7 pruebas
 * de contrato se ejecutan de verdad. Va en tests/Feature/ de la copia.
 */
class ContratoFormacionConFalsoTest extends ContratoFormacionTest
{
    protected function aceptarEnElErp(string $presupuestoRef): void
    {
        $referencia = array_search($presupuestoRef, cache()->get('erp-falso')['presupuestos'], true);
        event(new PresupuestoAceptado('formacion', $referencia, $presupuestoRef, 2, now()->toDateString()));
    }

    protected function mandarAlCliente(string $presupuestoRef): void
    {
        ErpFalso::mandarAlCliente($presupuestoRef);
    }

    protected function cobrarEntero(string $pedidoRef): void
    {
        event(new PedidoPagado('formacion', 'SIM-TEST-INS2', $pedidoRef, now()->format('Y-m-d H:i:s')));
    }
}
