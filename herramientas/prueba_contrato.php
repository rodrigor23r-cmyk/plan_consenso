<?php

declare(strict_types=1);

/*
 * Prueba rápida del contrato (sin Laravel ni BD): formatos, un IVA por agrupación, que el total
 * cuadre y PresupuestoBloqueado con una implementación falsa. Imprime además dos payloads JSON.
 * Uso (desde la raíz de plan_consenso):  php herramientas/prueba_contrato.php
 */

require $argv[1] ?? dirname(__DIR__) . '/contrato_servicio_general.php';

use App\Contratos\ServicioGeneral as C;

$json = static fn (object $o): string => json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

function debeFallar(string $que, callable $f): void
{
    try {
        $f();
        echo "  ✗ NO FALLÓ: {$que}\n";
    } catch (\InvalidArgumentException $e) {
        echo "  ✓ rechaza {$que}: {$e->getMessage()}\n";
    }
}

// Implementación falsa: cumple la interfaz y simula el bloqueo de la regla 8.
$falso = new class implements C\ServicioGeneral {
    private int $n = 100;
    public array $mandadosAlCliente = ['PRE-2026-0457'];
    public function registrarPresupuesto(C\Documento $presupuesto): string
    {
        if ($presupuesto->refExterna !== null && in_array($presupuesto->refExterna, $this->mandadosAlCliente, true)) {
            throw new C\PresupuestoBloqueado("{$presupuesto->refExterna} ya se mandó al cliente");
        }
        return $presupuesto->refExterna ?? 'PRE-FALSO-' . ++$this->n;
    }
    public function registrarPedido(C\Documento $pedido): C\PedidoRegistrado
    {
        return new C\PedidoRegistrado('PED-FALSO-' . ++$this->n, $pedido->cliente->empresaId ?? 900 + $this->n);
    }
    public function anular(string $refExterna, string $motivo): void {}
};

$backend = 'Curso Desarrollo Backend (intensivo)';

// Payloads de ejemplo para el registro de envíos (abreviados: solo la primera línea).
$cot = new C\Documento('COT-2026-0001', 1, C\Cliente::existente(1), [
    new C\Linea('COT-2026-0001/1', [$backend, 'Módulo: Programación en Java'], 'Docencia: docente Java senior',
        'hora', '60.00', '61.7350', '3704.10', 'EXENTO_FORM', '0.00'),
], '3704.10');
$ins = new C\Documento('INS-2026-0001', 1,
    C\Cliente::particularNuevo('Lucía Demo Particular', 'X0000002W', 'lucia@example.com', 'C/ Ejemplo 1, 28000 Madrid'), [
    new C\Linea('INS-2026-0001/1', ['Curso Prevención de riesgos laborales (20 h) · CUR-PRL-2027-03'],
        'Plaza: Módulo Prevención de riesgos laborales (20 h)', 'plaza', '1.00', '120.0000', '120.00', 'EXENTO_FORM', '0.00'),
], '120.00');
echo "PAYLOAD_COT ", $json($cot), "\n";
echo "PAYLOAD_INS ", $json($ins), "\n";

$r = $falso->registrarPedido($ins);
echo "pedido {$r->pedidoRef} → empresa_id {$r->empresaId}\n";
echo "presupuesto nuevo: ", $falso->registrarPresupuesto(new C\Documento('COT-2026-0002', 1, C\Cliente::existente(2), [], '0.00')), "\n";
try {
    $falso->registrarPresupuesto(new C\Documento('COT-2026-0001', 2, C\Cliente::existente(1), [], '0.00', 'PRE-2026-0457'));
    echo "  ✗ no lanzó PresupuestoBloqueado\n";
} catch (C\PresupuestoBloqueado $e) {
    echo "  ✓ PresupuestoBloqueado: {$e->getMessage()} → anular + cotización nueva\n";
}

echo "Comprobaciones del contrato:\n";
$coffee = static fn (array $agr) => new C\Linea('X/11', $agr, 'Coffee break', 'alumno_dia', '225.00', '4.0000', '900.00', 'REDUCIDO', '10.00');
$conserje = new C\Linea('X/10', [$backend], 'Conserjería', 'dia', '15.00', '41.1567', '617.35', 'EXENTO_FORM', '0.00');
debeFallar('una agrupación con dos IVA', fn () => new C\Documento('X', 1, C\Cliente::existente(1), [$conserje, $coffee([$backend])], '1517.35'));
$ok = new C\Documento('X', 1, C\Cliente::existente(1), [$conserje, $coffee([$backend, 'Servicios aparte'])], '1517.35');
echo "  ✓ acepta el coffee break en 'Servicios aparte' (", count($ok->lineas), " líneas)\n";
debeFallar('un total que no cuadra', fn () => new C\Documento('X', 1, C\Cliente::existente(1), [$conserje], '617.36'));
debeFallar('cantidad con 3 decimales', fn () => new C\Linea('X/1', ['A'], 'c', 'dia', '0.833', '1.0000', '0.83', 'EXENTO_FORM', '0.00'));
debeFallar('precio con 2 decimales', fn () => new C\Linea('X/1', ['A'], 'c', 'hora', '60', '61.74', '3704.40', 'EXENTO_FORM', '0.00'));
debeFallar('un float convertido a texto', fn () => new C\Linea('X/1', ['A'], 'c', 'hora', '60', '61.7350', '3704.1', 'EXENTO_FORM', '0.00'));

$e = new C\EdicionFinalizada('CUR-BACK-2027-01', 'COT-2026-0001', 'PRE-2026-0457', 1, 1, '2027-01-29');
echo 'EdicionFinalizada es AvisoEdicion: ', var_export($e instanceof C\AvisoEdicion, true), "\n";
