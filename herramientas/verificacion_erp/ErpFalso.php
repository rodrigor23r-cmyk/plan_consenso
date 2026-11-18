<?php

declare(strict_types=1);

namespace App\Verificacion;

use App\Contratos\ServicioGeneral as C;
use Illuminate\Support\Facades\DB;

/** ERP falso SOLO para verificar el simulador en una copia. No forma parte de la entrega. */
final class ErpFalso implements C\ServicioGeneral
{
    private static function estado(): array
    {
        return cache()->get('erp-falso', ['presupuestos' => [], 'mandados' => [], 'n' => 0]);
    }

    private static function guardar(array $estado): void
    {
        cache()->forever('erp-falso', $estado);
    }

    public static function mandarAlCliente(string $ref): void
    {
        $estado = self::estado();
        $estado['mandados'][] = $ref;
        self::guardar($estado);
    }

    public function registrarPresupuesto(C\Documento $p): string
    {
        $estado = self::estado();
        if ($p->refExterna === null) {
            if (isset($estado['presupuestos'][$p->referencia])) {
                throw new \RuntimeException("{$p->referencia} ya está registrado");
            }
            if (!DB::table('empresas')->where('id', $p->cliente->empresaId)->exists()) {
                throw new \RuntimeException("Cliente {$p->cliente->empresaId} desconocido");
            }
            $ref = 'PRE-FALSO-' . ++$estado['n'];
            $estado['presupuestos'][$p->referencia] = $ref;
            self::guardar($estado);

            return $ref;
        }
        if (in_array($p->refExterna, $estado['mandados'], true)) {
            throw new C\PresupuestoBloqueado("{$p->refExterna} ya se mandó al cliente");
        }

        return $p->refExterna;
    }

    public function registrarPedido(C\Documento $p): C\PedidoRegistrado
    {
        $estado = self::estado();
        $id = $p->cliente->empresaId
            ?? DB::table('empresas')->where('nif', $p->cliente->nif)->value('id')
            ?? DB::table('empresas')->insertGetId([
                'razon_social' => $p->cliente->nombre, 'nif' => $p->cliente->nif,
                'email' => $p->cliente->email, 'direccion' => $p->cliente->direccion, 'activo' => true,
            ]);
        $ref = 'PED-FALSO-' . ++$estado['n'];
        self::guardar($estado);

        return new C\PedidoRegistrado($ref, (int) $id);
    }

    public function anular(string $refExterna, string $motivo): void {}
}
