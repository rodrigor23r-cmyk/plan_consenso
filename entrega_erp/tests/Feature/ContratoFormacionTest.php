<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contratos\ServicioGeneral\PedidoPagado;
use App\Contratos\ServicioGeneral\PresupuestoAceptado;
use App\Contratos\ServicioGeneral\PresupuestoRechazado;
use App\Contratos\ServicioGeneral\ServicioGeneral;
use App\Simulador\Formacion\DocumentosDeEjemplo;
use App\Simulador\Formacion\EntornoLaravel;
use App\Simulador\Formacion\RegistroSimulador;
use App\Simulador\Formacion\SimuladorFormacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * PRUEBAS DE CONTRATO formación ⇄ ERP (van con el simulador y se borran con él).
 *
 * Comprueban que tu implementación de ServicioGeneral cumple contrato_servicio_general.php,
 * usando los mismos documentos que mandará formación. Se SALTAN mientras no haya
 * implementación registrada en el contenedor, así que no rompen la suite.
 *
 * Los tres métodos del bloque "Lo que solo sabe hacer el ERP" dependen de tus servicios:
 * rellénalos tú. Mientras no lo hagas, sus pruebas salen como incompletas.
 */
class ContratoFormacionTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $mensajes = [];

    private int $empresaId;

    protected function setUp(): void
    {
        parent::setUp();
        if (! $this->app->bound(ServicioGeneral::class)) {
            $this->markTestSkipped('Todavía no hay implementación de ServicioGeneral registrada en el contenedor.');
        }
        // Los eventos del ERP se interceptan aquí para comprobarlos con Event::assertDispatched.
        Event::fake([PresupuestoAceptado::class, PresupuestoRechazado::class, PedidoPagado::class]);
        $this->empresaId = DB::table('empresas')->insertGetId(['razon_social' => '[SIM] Cliente de prueba', 'activo' => true]);
    }

    // ---- Lo que solo sabe hacer el ERP: rellénalo con tus servicios ------------------

    /** Haz lo que hace tu ERP cuando el cliente acepta el presupuesto $presupuestoRef. */
    protected function aceptarEnElErp(string $presupuestoRef): void
    {
        $this->markTestIncomplete('Rellena aceptarEnElErp() con tu flujo de aceptación.');
    }

    /** Manda el presupuesto al cliente: desde ese momento deja de ser borrador. */
    protected function mandarAlCliente(string $presupuestoRef): void
    {
        $this->markTestIncomplete('Rellena mandarAlCliente() con tu flujo de envío al cliente.');
    }

    /** Registra cobros que cubran entero el pedido $pedidoRef. */
    protected function cobrarEntero(string $pedidoRef): void
    {
        $this->markTestIncomplete('Rellena cobrarEntero() con tu flujo de facturas y cobros.');
    }

    // ---- Órdenes: formación → ERP -----------------------------------------------------

    public function test_registra_presupuestos_versiones_y_minimos(): void
    {
        $simulador = $this->simulador();
        $simulador->presupuesto($this->empresaId);
        $simulador->minimo($this->empresaId);

        $this->sinFallos($simulador);
    }

    public function test_registra_pedidos_y_no_duplica_fichas_de_particulares(): void
    {
        $simulador = $this->simulador();
        $simulador->pedido();

        $this->sinFallos($simulador);
    }

    public function test_anula_presupuestos_y_pedidos(): void
    {
        $simulador = $this->simulador();
        $presupuesto = $simulador->minimo($this->empresaId);
        $pedido = $simulador->pedido();
        $this->assertNotNull($presupuesto, implode("\n", $this->mensajes));
        $this->assertNotNull($pedido, implode("\n", $this->mensajes));

        $simulador->anular([$presupuesto => 'Prueba de contrato', $pedido => 'Prueba de contrato']);

        $this->sinFallos($simulador);
    }

    public function test_bloquea_versiones_nuevas_de_un_presupuesto_mandado_al_cliente(): void
    {
        $simulador = $this->simulador();
        $ref = $simulador->presupuesto($this->empresaId);
        $this->assertNotNull($ref, implode("\n", $this->mensajes));

        $this->mandarAlCliente($ref);
        $simulador->bloqueo($ref);

        $this->sinFallos($simulador);
    }

    // ---- Hechos: ERP → formación ------------------------------------------------------

    public function test_al_aceptar_lanza_presupuesto_aceptado_con_la_ultima_version(): void
    {
        $ref = $this->simulador()->presupuesto($this->empresaId);   // manda la versión 1 y la 2
        $this->assertNotNull($ref, implode("\n", $this->mensajes));

        $this->aceptarEnElErp($ref);

        Event::assertDispatched(PresupuestoAceptado::class, fn (PresupuestoAceptado $e) => $e->origen === 'formacion'
            && $e->referencia === 'SIM-TEST-COT1'
            && $e->presupuestoRef === $ref
            && $e->version === 2);
    }

    public function test_al_cobrar_entero_lanza_pedido_pagado(): void
    {
        $pedido = $this->simulador()->pedido();
        $this->assertNotNull($pedido, implode("\n", $this->mensajes));

        $this->cobrarEntero($pedido);

        Event::assertDispatched(PedidoPagado::class, fn (PedidoPagado $e) => $e->origen === 'formacion'
            && $e->pedidoRef === $pedido
            && str_starts_with($e->referencia, 'SIM-TEST-INS'));
    }

    // ---- Hechos: formación → ERP (tus listeners de facturación por hitos) ---------------

    public function test_admite_los_avisos_de_hitos_de_un_presupuesto_aceptado(): void
    {
        $simulador = $this->simulador();
        $terminado = $simulador->presupuesto($this->empresaId);
        $cancelado = $simulador->minimo($this->empresaId);
        $this->assertNotNull($terminado, implode("\n", $this->mensajes));
        $this->assertNotNull($cancelado, implode("\n", $this->mensajes));

        $this->aceptarEnElErp($terminado);
        $this->aceptarEnElErp($cancelado);
        $simulador->hitos($terminado);
        $simulador->hitos($cancelado, cancelar: true);

        $this->sinFallos($simulador);
    }

    // ---- Ayudas -------------------------------------------------------------------------

    private function simulador(): SimuladorFormacion
    {
        return new SimuladorFormacion(
            $this->app->make(ServicioGeneral::class),
            new DocumentosDeEjemplo(app_path('Simulador/Formacion/documentos')),
            new RegistroSimulador(null),
            new EntornoLaravel(function (string $nivel, string $mensaje): void {
                $this->mensajes[] = "[{$nivel}] {$mensaje}";
            }),
            'TEST',
        );
    }

    private function sinFallos(SimuladorFormacion $simulador): void
    {
        $this->assertSame([], $simulador->fallos(), "El ERP no cumple el contrato:\n" . implode("\n", $this->mensajes));
    }
}
