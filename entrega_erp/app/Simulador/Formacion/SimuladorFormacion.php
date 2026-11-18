<?php

declare(strict_types=1);

namespace App\Simulador\Formacion;

use App\Contratos\ServicioGeneral\Cliente;
use App\Contratos\ServicioGeneral\EdicionCancelada;
use App\Contratos\ServicioGeneral\EdicionFinalizada;
use App\Contratos\ServicioGeneral\EdicionIniciada;
use App\Contratos\ServicioGeneral\PedidoRegistrado;
use App\Contratos\ServicioGeneral\PresupuestoBloqueado;
use App\Contratos\ServicioGeneral\ServicioGeneral;
use Throwable;

/**
 * SIMULADOR DEL MÓDULO DE FORMACIÓN (temporal).
 *
 * Hace lo que hará formación cuando esté en este repositorio: llama a la implementación de
 * ServicioGeneral y lanza los avisos de hitos, siempre dentro de una transacción. Además
 * COMPRUEBA las respuestas según contrato_servicio_general.php y anota cada fallo.
 *
 * Las referencias que inventa empiezan por "SIM-": así se reconocen y se pueden borrar.
 */
final class SimuladorFormacion
{
    /** Particular de prueba: siempre el mismo NIF, para comprobar que el ERP no duplica fichas. */
    private const PARTICULAR = ['Particular Simulado', 'X0000002W', 'particular.simulado@example.test', 'C/ Ejemplo 1, 28000 Madrid'];

    /** @var list<string> */
    private array $fallos = [];

    private readonly string $prefijo;

    public function __construct(
        private readonly ServicioGeneral $erp,
        private readonly DocumentosDeEjemplo $documentos,
        private readonly RegistroSimulador $registro,
        private readonly Entorno $entorno,
        ?string $ejecucion = null,
    ) {
        $this->prefijo = 'SIM-' . ($ejecucion ?? date('ymd-His'));
    }

    /** @return list<string> las comprobaciones que han fallado */
    public function fallos(): array
    {
        return $this->fallos;
    }

    /**
     * Lo que hace formación sin esperar a nadie: dos presupuestos, pedidos y anulaciones.
     * Los hitos no van aquí porque necesitan un presupuesto ACEPTADO en el ERP.
     */
    public function todo(int $empresaId): void
    {
        $this->presupuesto($empresaId);
        $conMinimo = $this->minimo($empresaId);
        $pedido = $this->pedido();

        $anular = [];
        if ($pedido !== null) {
            $anular[$pedido] = 'Simulación: la reserva caducó sin cobro';
        }
        if ($conMinimo !== null) {
            $anular[$conMinimo] = 'Simulación: sustituido por otra cotización';
        }
        $this->anular($anular);
    }

    /** Alta, versión 2 mientras sigue en borrador y alta repetida. Devuelve la referencia del ERP. */
    public function presupuesto(int $empresaId): ?string
    {
        $this->titulo('Presupuesto in company · registrarPresupuesto()');
        $referencia = "{$this->prefijo}-COT1";
        $cliente = Cliente::existente($empresaId);

        $v1 = $this->documentos->crear(DocumentosDeEjemplo::BACKEND, $referencia, 1, $cliente);
        $ref = $this->paso(
            "Alta de {$referencia}: " . count($v1->lineas) . " líneas, {$v1->totalBase} €, empresa {$empresaId}",
            fn () => $this->erp->registrarPresupuesto($v1),
        );
        if ($ref === null) {
            return null;
        }
        $this->comprobarReferencia('presupuesto', $ref);
        $this->registro->documento('presupuesto', $referencia, $ref, 1, $empresaId, DocumentosDeEjemplo::BACKEND);

        $v2 = $this->documentos->crear(DocumentosDeEjemplo::BACKEND, $referencia, 2, $cliente, $ref);
        $ref2 = $this->paso(
            "Versión 2 de {$referencia} con refExterna {$ref} (sigue en borrador)",
            fn () => $this->erp->registrarPresupuesto($v2),
        );
        if ($ref2 !== null) {
            $this->comprobar(
                $ref2 === $ref,
                "La versión 2 devuelve la misma referencia ({$ref})",
                "La versión 2 devolvió «{$ref2}» en vez de «{$ref}»",
            );
            $this->registro->documento('presupuesto', $referencia, $ref, 2, $empresaId, DocumentosDeEjemplo::BACKEND);
        }

        $this->debeFallar(
            "Alta repetida de {$referencia} sin refExterna: no se duplica",
            fn () => $this->erp->registrarPresupuesto($v1),
        );

        return $ref;
    }

    /** Presupuesto con línea de mínimo (5 alumnos, se facturan 8). Devuelve la referencia del ERP. */
    public function minimo(int $empresaId): ?string
    {
        $this->titulo('Presupuesto con mínimo de alumnos · registrarPresupuesto()');
        $referencia = "{$this->prefijo}-COT2";
        $documento = $this->documentos->crear(DocumentosDeEjemplo::PRL_MINIMO, $referencia, 1, Cliente::existente($empresaId));

        $ref = $this->paso(
            "Alta de {$referencia}: 5 alumnos con mínimo de 8 → {$documento->totalBase} €",
            fn () => $this->erp->registrarPresupuesto($documento),
        );
        if ($ref !== null) {
            $this->comprobarReferencia('presupuesto', $ref);
            $this->registro->documento('presupuesto', $referencia, $ref, 1, $empresaId, DocumentosDeEjemplo::PRL_MINIMO);
        }

        return $ref;
    }

    /** Pedidos de inscripción: particular nuevo, el mismo que repite y el mismo NIF "como nuevo". */
    public function pedido(): ?string
    {
        $this->titulo('Pedido de una inscripción · registrarPedido()');
        $particularNuevo = Cliente::particularNuevo(...self::PARTICULAR);

        $ins1 = "{$this->prefijo}-INS1";
        $primero = $this->paso(
            "Pedido {$ins1}: 1 plaza, paga un particular (NIF " . self::PARTICULAR[1] . ')',
            fn () => $this->erp->registrarPedido($this->documentos->crear(DocumentosDeEjemplo::PLAZA_PRL, $ins1, 1, $particularNuevo)),
        );
        if (!$primero instanceof PedidoRegistrado) {
            return null;
        }
        $this->comprobarReferencia('pedido', $primero->pedidoRef);
        $this->comprobar(
            $this->entorno->existeEmpresa($primero->empresaId),
            "El particular tiene ficha: empresas.id = {$primero->empresaId}",
            "Devolvió empresaId {$primero->empresaId}, que no existe en empresas",
        );
        $this->registro->documento('pedido', $ins1, $primero->pedidoRef, 1, $primero->empresaId, DocumentosDeEjemplo::PLAZA_PRL);

        $ins2 = "{$this->prefijo}-INS2";
        $segundo = $this->paso(
            "Pedido {$ins2}: el mismo particular vuelve a comprar con Cliente::existente({$primero->empresaId})",
            fn () => $this->erp->registrarPedido(
                $this->documentos->crear(DocumentosDeEjemplo::PLAZA_PRL, $ins2, 1, Cliente::existente($primero->empresaId))
            ),
        );
        if ($segundo instanceof PedidoRegistrado) {
            $this->comprobar(
                $segundo->empresaId === $primero->empresaId,
                'Lo cobra a la misma ficha',
                "Devolvió empresaId {$segundo->empresaId} en vez de {$primero->empresaId}",
            );
            $this->comprobar(
                $segundo->pedidoRef !== $primero->pedidoRef,
                "Es otro pedido: {$segundo->pedidoRef}",
                "Devolvió la misma referencia que el pedido anterior ({$primero->pedidoRef})",
            );
            $this->registro->documento('pedido', $ins2, $segundo->pedidoRef, 1, $segundo->empresaId, DocumentosDeEjemplo::PLAZA_PRL);
        }

        $ins3 = "{$this->prefijo}-INS3";
        $tercero = $this->paso(
            "Pedido {$ins3}: llega como particular nuevo, pero su NIF ya tiene ficha",
            fn () => $this->erp->registrarPedido($this->documentos->crear(DocumentosDeEjemplo::PLAZA_PRL, $ins3, 1, $particularNuevo)),
        );
        if ($tercero instanceof PedidoRegistrado) {
            $this->comprobar(
                $tercero->empresaId === $primero->empresaId,
                'Reutiliza la ficha por NIF en vez de duplicarla',
                "Creó otra ficha (empresas.id = {$tercero->empresaId}) para un NIF que ya tenía la {$primero->empresaId}",
            );
            $this->registro->documento('pedido', $ins3, $tercero->pedidoRef, 1, $tercero->empresaId, DocumentosDeEjemplo::PLAZA_PRL);
        }

        return ($segundo instanceof PedidoRegistrado ? $segundo : $primero)->pedidoRef;
    }

    /**
     * Avisos de hitos de una edición cerrada: iniciada y finalizada (o cancelada a medias).
     * Úsalo con un presupuesto que ya hayas ACEPTADO en el ERP: en la realidad, formación solo
     * crea ediciones al recibir PresupuestoAceptado.
     */
    public function hitos(?string $presupuestoRef = null, bool $cancelar = false): void
    {
        $this->titulo($cancelar ? 'Edición cancelada a medias · eventos' : 'Hitos de una edición cerrada · eventos');
        $encontrado = $presupuestoRef !== null ? $this->registro->buscarPorRef($presupuestoRef) : $this->registro->ultimo('presupuesto');
        if ($encontrado === null && $presupuestoRef === null) {
            $this->fallo('No hay presupuesto simulado: ejecuta antes "presupuesto" o pasa --ref=<presupuesto aceptado>');

            return;
        }
        [$referencia, $documento] = $encontrado ?? ["{$this->prefijo}-COT-EXTERNA", ['ref' => $presupuestoRef]];
        $ref = $documento['ref'];
        $edicion = "{$referencia}-G1";
        $hoy = date('Y-m-d');

        $this->paso(
            "EdicionIniciada: {$edicion}, grupo 1 de 1, presupuesto {$ref}",
            fn () => $this->entorno->lanzar(new EdicionIniciada($edicion, $referencia, $ref, 1, 1, $hoy)),
        );
        $this->paso(
            $cancelar
                ? "EdicionCancelada: {$edicion}, a medias (tú decides qué se factura o abona)"
                : "EdicionFinalizada: {$edicion} (p. ej. facturar el 70 % al terminar)",
            fn () => $this->entorno->lanzar($cancelar
                ? new EdicionCancelada($edicion, $referencia, $ref, 1, 1, $hoy)
                : new EdicionFinalizada($edicion, $referencia, $ref, 1, 1, $hoy)),
        );
    }

    /** @param array<string, string> $refs referencia del ERP => motivo */
    public function anular(array $refs): void
    {
        $this->titulo('Anulaciones · anular()');
        if ($refs === []) {
            $this->fallo('Nada que anular: ejecuta antes "pedido" o pasa --ref=<presupuesto o pedido>');

            return;
        }
        foreach ($refs as $ref => $motivo) {
            $ref = (string) $ref;
            $fallosAntes = count($this->fallos);
            $this->paso("Anular {$ref}: {$motivo}", fn () => $this->erp->anular($ref, $motivo));
            if (count($this->fallos) === $fallosAntes) {
                $this->registro->anulado($ref);   // para que hitos y bloqueo no lo vuelvan a coger
            }
        }
    }

    /**
     * Pide una versión nueva de un presupuesto que ya mandaste al cliente: debe lanzar
     * PresupuestoBloqueado. Antes, manda ese presupuesto al cliente desde el ERP.
     */
    public function bloqueo(?string $presupuestoRef = null): void
    {
        $this->titulo('Versión nueva de un presupuesto ya mandado al cliente · PresupuestoBloqueado');
        $encontrado = $presupuestoRef !== null ? $this->registro->buscarPorRef($presupuestoRef) : $this->registro->ultimo('presupuesto');
        if ($encontrado === null) {
            $this->fallo('Ese presupuesto no lo ha mandado el simulador: usa --ref con uno simulado (formacion:simular registro)');

            return;
        }
        [$referencia, $documento] = $encontrado;
        $version = $documento['version'] + 1;
        $nueva = $this->documentos->crear(
            $documento['plantilla'],
            $referencia,
            $version,
            Cliente::existente($documento['empresaId']),
            $documento['ref'],
        );

        $this->debeFallar(
            "Versión {$version} de {$referencia} ({$documento['ref']}), ya mandado al cliente",
            fn () => $this->erp->registrarPresupuesto($nueva),
            PresupuestoBloqueado::class,
        );
    }

    // ---- Comprobaciones -------------------------------------------------------------

    private function paso(string $descripcion, callable $accion): mixed
    {
        try {
            $resultado = $this->entorno->enTransaccion($accion);
        } catch (Throwable $e) {
            $this->fallo("{$descripcion} → lanzó " . $this->describir($e));

            return null;
        }
        $this->entorno->informar('ok', $descripcion);

        return $resultado;
    }

    /**
     * Espera una excepción. Con \Exception vale cualquiera menos PresupuestoBloqueado, que
     * para formación significa otra cosa (contrato, regla 8).
     */
    private function debeFallar(string $descripcion, callable $accion, string $esperada = \Exception::class): void
    {
        try {
            $this->entorno->enTransaccion($accion);
        } catch (Throwable $e) {
            $confunde = $esperada !== PresupuestoBloqueado::class && $e instanceof PresupuestoBloqueado;
            if ($e instanceof $esperada && !$confunde) {
                $this->entorno->informar('ok', "{$descripcion} → " . $this->describir($e));
            } else {
                $this->fallo("{$descripcion} → se esperaba " . $this->corto($esperada) . ' y lanzó ' . $this->describir($e));
            }

            return;
        }
        $this->fallo("{$descripcion} → no lanzó nada; se esperaba " . $this->corto($esperada));
    }

    private function comprobarReferencia(string $tipo, string $ref): void
    {
        $this->comprobar(
            $ref !== '' && mb_strlen($ref) <= 40,
            "Referencia de {$tipo}: {$ref}",
            "La referencia de {$tipo} «{$ref}» está vacía o pasa de 40 caracteres",
        );
    }

    private function comprobar(bool $cumple, string $siCumple, string $siNo): void
    {
        $cumple ? $this->entorno->informar('ok', $siCumple) : $this->fallo($siNo);
    }

    private function fallo(string $mensaje): void
    {
        $this->fallos[] = $mensaje;
        $this->entorno->informar('fallo', $mensaje);
    }

    private function titulo(string $titulo): void
    {
        $this->entorno->informar('titulo', $titulo);
    }

    private function describir(Throwable $e): string
    {
        return $this->corto($e::class) . ': ' . $e->getMessage();
    }

    private function corto(string $clase): string
    {
        return substr((string) strrchr('\\' . $clase, '\\'), 1);
    }
}
