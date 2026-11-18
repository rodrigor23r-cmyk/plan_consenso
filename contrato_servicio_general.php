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

namespace App\Contratos\ServicioGeneral;

// =============================================================================
//  ÓRDENES: formación → ERP
// =============================================================================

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

/** El ERP ya mandó este presupuesto al cliente: no admite versiones nuevas (regla 8). */
final class PresupuestoBloqueado extends \RuntimeException {}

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

final readonly class Cliente
{
    private function __construct(
        public ?int $empresaId,
        public ?string $nombre = null,
        public ?string $nif = null,
        public ?string $email = null,
        public ?string $direccion = null,
    ) {}

    /** Empresa, o particular que ya tiene ficha: empresas.id del ERP. */
    public static function existente(int $empresaId): self
    {
        return new self($empresaId);
    }

    /** Particular que compra por primera vez: el ERP lo da de alta en empresas. */
    public static function particularNuevo(string $nombre, string $nif, string $email, string $direccion): self
    {
        return new self(null, $nombre, $nif, $email, $direccion);
    }
}

final readonly class Linea
{
    /**
     * @param list<string> $agrupacion el concepto de la propuesta, por niveles:
     *                                 ['Curso Desarrollo Backend (intensivo)', 'Módulo: Programación en Java']
     */
    public function __construct(
        public string $ref,             // 'COT-2026-0001/1': para citarla en una factura parcial
        public array $agrupacion,
        public string $concepto,
        public string $unidad,          // hora | dia | alumno | alumno_hora | alumno_dia | grupo | ud | plaza
        public string $cantidad,        // "60", "7.50": como mucho 2 decimales
        public string $precioUnitario,  // "61.7350": siempre 4 decimales
        public string $importe,         // "3704.10" = cantidad × precio, redondeado a 2
        public string $iva,             // código: 'EXENTO_FORM' | 'GENERAL' | 'REDUCIDO'
        public string $porcentajeIva,   // "0.00" | "21.00" | "10.00": el ERP no tiene tabla de IVA
    ) {
        self::formato('cantidad', $cantidad, '/^\d+(\.\d{1,2})?$/D');
        self::formato('precioUnitario', $precioUnitario, '/^\d+\.\d{4}$/D');
        self::formato('importe', $importe, '/^\d+\.\d{2}$/D');
        self::formato('porcentajeIva', $porcentajeIva, '/^\d{1,2}\.\d{2}$/D');
    }

    private static function formato(string $campo, string $valor, string $patron): void
    {
        if (!preg_match($patron, $valor)) {
            throw new \InvalidArgumentException("Línea: {$campo} «{$valor}» no tiene el formato acordado.");
        }
    }
}

final readonly class PedidoRegistrado
{
    public function __construct(
        public string $pedidoRef,   // 'PED-2026-0101'
        public int $empresaId,      // quien paga (nueva fila si era un particular sin ficha)
    ) {}
}

// =============================================================================
//  HECHOS que lanza formación → los escucha el ERP
//  Hitos de las ediciones CERRADAS (in company), para facturar por hitos.
//  Una edición es un grupo de la cotización (grupo n de N). Cuánto factura en cada
//  hito (70 % al terminar...) y cómo reparte entre grupos lo decide el ERP.
// =============================================================================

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

final readonly class EdicionIniciada extends AvisoEdicion {}

final readonly class EdicionFinalizada extends AvisoEdicion {}

/** Antes de empezar o a medias: el ERP decide qué factura o abona. */
final readonly class EdicionCancelada extends AvisoEdicion {}

// =============================================================================
//  HECHOS que lanza el ERP → los escucha formación
//  Llevan `origen` porque el ERP también los lanza para auditorías, eventos,
//  catering...: formación ignora los que no son suyos.
// =============================================================================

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
