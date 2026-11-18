<?php

declare(strict_types=1);

/*
 * =============================================================================
 *  CONTRATO entre FORMACIÓN (plan_consenso) y el ERP de la consultoría
 *  (ERP_consultoria), que presupuesta, factura y cobra todos los servicios.
 *  Propuesta v0.5 (2026-11-18) · va con modelo_presupuestos.sql v0.5
 * =============================================================================
 *
 *  Formación es entera de plan_consenso. Misma aplicación Laravel y misma base de datos.
 *
 *  REGLAS
 *  1. ÓRDENES (formación necesita una respuesta): interfaz ServicioGeneral.
 *     La implementa el ERP y la registra en un ServiceProvider:
 *         $this->app->bind(ServicioGeneral::class, SuImplementacion::class);
 *     Mientras no exista, formación usa una implementación falsa; y mientras formación no
 *     esté en el repositorio del ERP, el ERP usa el simulador de entrega_erp/ (LEEME.md).
 *  2. HECHOS (nadie espera respuesta): eventos de Laravel, en los dos sentidos.
 *  3. Todo es SÍNCRONO y va dentro de la transacción de quien llama o lanza el evento:
 *     si una de las dos partes falla, se deshace todo. Sin colas, reintentos ni claves de
 *     idempotencia. Condiciones: la misma conexión de BD y listeners síncronos (o, si
 *     alguno va a cola, con $afterCommit = true).
 *  4. Dinero y cantidades siempre como string con decimales fijos, nunca float:
 *     cantidad hasta 2 decimales ("60", "7.50"), precio unitario 4 ("61.7350"),
 *     importes 2 ("3704.10"), porcentaje de IVA 2 ("21.00"). Linea y Documento lo
 *     comprueban al construirse.
 *  5. Nunca viajan costes ni márgenes.
 *  6. Cada parte guarda las referencias de la otra (presupuesto_ref, pedido_ref) y NUNCA
 *     lee ni escribe las tablas de la otra. Única excepción: `empresas`, el maestro de
 *     clientes del ERP. Formación la lee para elegir cliente y guarda empresa_id con clave
 *     foránea, pero no escribe en ella: a los particulares los da de alta el ERP en
 *     registrarPedido().
 *  7. Una agrupación es un concepto de la propuesta del ERP, y sus líneas son las partidas.
 *     Todas las líneas de una agrupación llevan el MISMO IVA, para poder facturar por
 *     concepto. Documento lo comprueba.
 *  8. Un presupuesto admite versiones nuevas solo mientras el ERP lo tiene en BORRADOR.
 *     Si ya lo mandó al cliente, registrarPresupuesto() lanza PresupuestoBloqueado:
 *     formación anula el presupuesto y manda una cotización nueva que lo sustituye.
 *
 *  CÓMO ENCAJA EN EL ERP (lo que tiene que preparar él)
 *  - Documento de presupuesto → propuestas + propuesta_destinatarios + propuesta_versiones.
 *    Añadir a propuestas: origen ('formacion') y referencia_origen ('COT-2026-0001').
 *    Las de formación no se editan desde su formulario: si se recalculan, el reparto se rompe.
 *  - Agrupación → conceptos_propuesta. Linea → partidas_concepto_propuesta, añadiendo
 *    ref_origen, porcentaje_iva y precio_unitario DECIMAL(12,4) (también en lineas_factura).
 *  - Documento de pedido (inscripción) → propuesta y encargo ya aceptados en un solo paso.
 *  - Cliente::particularNuevo → fila nueva en empresas con el rol 'particular'.
 *  - Lanzar PresupuestoAceptado / PresupuestoRechazado desde su decisión del encargo,
 *    y PedidoPagado cuando los cobros cubran la factura (un observer en Cobro).
 *  - Retirar sus tablas y pantallas de formación (cursos, ediciones_curso,
 *    inscripciones_edicion, participantes_curso, sesiones_curso, sesion_docente,
 *    edicion_docente, edicion_empresa, centros_formacion, edicion_centro, centro_gestor,
 *    asistencias_sesion, documentos_formacion, curso_proyecto). Su `cursos` choca de nombre
 *    con la de formación.
 *
 *  Al pasar a Laravel: una clase por fichero en app/Contratos/ServicioGeneral/.
 *  Si algún día se separan las aplicaciones, solo cambia la implementación de la
 *  interfaz (pasa a ser un cliente HTTP) y los eventos pasan a ser webhooks.
 */

// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.

namespace App\Contratos\ServicioGeneral;

interface ServicioGeneral
{
    /**
     * Presupuesto in company: alta, o NUEVA VERSIÓN completa de uno ya mandado
     * (con $presupuesto->refExterna = la referencia que devolvió la primera vez).
     * - Una versión nueva devuelve la MISMA referencia.
     * - Un alta repetida (misma referencia y sin refExterna) no se duplica: lanza \RuntimeException.
     * - La referencia devuelta cabe en 40 caracteres (formación la guarda en VARCHAR(40)).
     *
     * @return string referencia del presupuesto, p. ej. 'PRE-2026-0457'
     * @throws PresupuestoBloqueado si pide una versión nueva y el ERP ya no lo tiene en borrador
     * @throws \Exception           si no puede registrarlo por otro motivo (alta repetida, cliente
     *                              desconocido...). Formación solo distingue PresupuestoBloqueado:
     *                              cualquier otra excepción deshace la operación y se muestra.
     */
    public function registrarPresupuesto(Documento $presupuesto): string;

    /**
     * Pedido ya aceptado: inscripción en una convocatoria abierta.
     * Si el pagador es un particular sin ficha, lo da de alta en `empresas`; si ya existe
     * una empresa con ese NIF, la reutiliza en vez de duplicarla.
     * Queda pendiente de cobro; cuando esté cobrado ENTERO, lanza PedidoPagado.
     * La referencia del pedido cabe en 40 caracteres.
     *
     * @throws \Exception si no puede registrarlo (cualquier excepción deshace la operación)
     */
    public function registrarPedido(Documento $pedido): PedidoRegistrado;

    /**
     * Anula un presupuesto o un pedido: reserva caducada, baja, convocatoria cancelada,
     * presupuesto sustituido por otro...
     * Si el pedido ya estaba cobrado, el reembolso es cosa del ERP.
     */
    public function anular(string $refExterna, string $motivo): void;
}
