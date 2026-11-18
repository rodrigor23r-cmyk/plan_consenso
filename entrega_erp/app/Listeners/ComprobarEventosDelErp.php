<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contratos\ServicioGeneral\PedidoPagado;
use App\Contratos\ServicioGeneral\PresupuestoAceptado;
use App\Contratos\ServicioGeneral\PresupuestoRechazado;
use App\Simulador\Formacion\RegistroSimulador;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * SIMULADOR TEMPORAL: hace de formación al RECIBIR los eventos del ERP.
 *
 * Laravel lo registra solo (descubrimiento de listeners en app/Listeners). Comprueba cada
 * evento contra lo que el simulador mandó (storage/app/simulador-formacion.json), lo anota
 * en ese registro y en el log, y con ESTRICTO lanza una excepción si no cuadra: eso deshace
 * tu operación, igual que hará el módulo real (por ejemplo, si aceptas una versión que no
 * es la última que mandó formación).
 */
final class ComprobarEventosDelErp
{
    public const ESTRICTO = true;

    public function handlePresupuestoAceptado(PresupuestoAceptado $evento): void
    {
        $this->comprobar('PresupuestoAceptado', $evento->origen, $evento->referencia, [
            'presupuestoRef' => $evento->presupuestoRef,
            'version' => $evento->version,
            'fecha' => $evento->fecha,
        ], fn (array $documento) => $this->problemasDePresupuesto($documento, $evento->presupuestoRef, $evento->version, $evento->fecha));
    }

    public function handlePresupuestoRechazado(PresupuestoRechazado $evento): void
    {
        $this->comprobar('PresupuestoRechazado', $evento->origen, $evento->referencia, [
            'presupuestoRef' => $evento->presupuestoRef,
            'version' => $evento->version,
            'fecha' => $evento->fecha,
            'motivo' => $evento->motivo,
        ], fn (array $documento) => $this->problemasDePresupuesto($documento, $evento->presupuestoRef, $evento->version, $evento->fecha));
    }

    public function handlePedidoPagado(PedidoPagado $evento): void
    {
        $this->comprobar('PedidoPagado', $evento->origen, $evento->referencia, [
            'pedidoRef' => $evento->pedidoRef,
            'fecha' => $evento->fecha,
        ], function (array $documento) use ($evento): array {
            $problemas = [];
            if ($documento['tipo'] !== 'pedido') {
                $problemas[] = "{$evento->referencia} es un presupuesto, no un pedido";
            }
            if ($documento['ref'] !== $evento->pedidoRef) {
                $problemas[] = "pedidoRef «{$evento->pedidoRef}» no es la que devolvió registrarPedido() («{$documento['ref']}»)";
            }
            if (!$this->fechaValida($evento->fecha, 'Y-m-d H:i:s')) {
                $problemas[] = "fecha «{$evento->fecha}» no tiene el formato Y-m-d H:i:s";
            }

            return $problemas;
        });
    }

    /** @return list<string> */
    private function problemasDePresupuesto(array $documento, string $presupuestoRef, int $version, string $fecha): array
    {
        $problemas = [];
        if ($documento['tipo'] !== 'presupuesto') {
            $problemas[] = 'es un pedido, no un presupuesto';
        }
        if ($documento['ref'] !== $presupuestoRef) {
            $problemas[] = "presupuestoRef «{$presupuestoRef}» no es la que devolvió registrarPresupuesto() («{$documento['ref']}»)";
        }
        if ($version !== $documento['version']) {
            $problemas[] = "versión {$version}, pero la última que mandó formación es la {$documento['version']}";
        }
        if (!$this->fechaValida($fecha, 'Y-m-d')) {
            $problemas[] = "fecha «{$fecha}» no tiene el formato Y-m-d";
        }

        return $problemas;
    }

    /** @param \Closure(array<string, mixed>): list<string> $reglas */
    private function comprobar(string $evento, string $origen, string $referencia, array $datos, \Closure $reglas): void
    {
        if ($origen !== 'formacion') {
            return;     // de auditorías, eventos, catering...: no es de formación
        }

        $registro = new RegistroSimulador(storage_path('app/simulador-formacion.json'));
        $documento = $registro->buscar($referencia);
        $problemas = $documento === null
            ? ["referencia «{$referencia}» desconocida: formación no ha mandado ese documento"]
            : $reglas($documento);
        $registro->evento($evento, $referencia, $datos, $problemas);

        if ($problemas === []) {
            Log::info("[simulador formación] {$evento} {$referencia}: correcto");

            return;
        }
        $mensaje = "[simulador formación] {$evento} {$referencia}: " . implode('; ', $problemas);
        Log::warning($mensaje);
        if (self::ESTRICTO) {
            throw new RuntimeException($mensaje);
        }
    }

    private function fechaValida(string $fecha, string $formato): bool
    {
        $leida = \DateTimeImmutable::createFromFormat("!{$formato}", $fecha);

        return $leida !== false && $leida->format($formato) === $fecha;
    }
}
