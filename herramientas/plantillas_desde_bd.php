<?php

declare(strict_types=1);

/*
 * Regenera las plantillas JSON del simulador (entrega_erp/app/Simulador/Formacion/documentos)
 * desde la vista v_lineas_contrato. Necesita la base de prueba con modelo_presupuestos.sql
 * cargado en plan_consenso_demo, en 127.0.0.1:3399, usuario root sin contraseña
 * (ver CONTEXTO.md, "Cómo se prueba"). Hazlo si cambian los datos de ejemplo o el cálculo.
 * Uso (desde la raíz de plan_consenso):  php herramientas/plantillas_desde_bd.php
 */

require $argv[1] ?? dirname(__DIR__) . '/contrato_servicio_general.php';
$destino = $argv[2] ?? dirname(__DIR__) . '/entrega_erp/app/Simulador/Formacion/documentos';

use App\Contratos\ServicioGeneral as C;

$pdo = new PDO('mysql:host=127.0.0.1;port=3399;dbname=plan_consenso_demo;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_STRINGIFY_FETCHES => true,
]);

$plantillas = [
    'presupuesto-backend.json' => ['COT-2026-0001',
        'Curso Desarrollo Backend, intensivo, in company: 15 alumnos, 1 grupo, 120 h en 15 días. '
        . 'Tarifa 15 × 680 € repartida entre 10 recursos; el coffee break va aparte con IVA reducido.'],
    'presupuesto-prl-minimo.json' => ['COT-2026-0002',
        'Curso PRL (20 h) in company: 5 alumnos con mínimo de 8 por grupo. '
        . 'Se reparten 5 × 120 € y las 3 plazas hasta el mínimo van en una línea propia.'],
    'pedido-plaza-prl.json' => ['INS-2026-0001',
        'Inscripción de 1 plaza en la convocatoria abierta de PRL (120 €): una línea por módulo.'],
];

foreach ($plantillas as $fichero => [$referencia, $descripcion]) {
    $q = $pdo->prepare('SELECT * FROM v_lineas_contrato WHERE referencia = ? ORDER BY orden');
    $q->execute([$referencia]);
    $lineas = [];
    $objetos = [];
    foreach ($q as $l) {
        $linea = [
            'agrupacion' => explode(' > ', $l['agrupacion']),
            'concepto' => $l['concepto'],
            'unidad' => $l['unidad'],
            'cantidad' => $l['cantidad'],
            'precioUnitario' => $l['precio_unitario'],
            'importe' => $l['importe'],
            'iva' => $l['iva_codigo'],
            'porcentajeIva' => $l['iva_porcentaje'],
        ];
        $lineas[] = $linea;
        $objetos[] = new C\Linea("X/{$l['orden']}", ...array_values($linea));
    }
    $total = $pdo->prepare('SELECT SUM(importe) FROM v_lineas_contrato WHERE referencia = ?');
    $total->execute([$referencia]);
    $totalBase = (string) $total->fetchColumn();

    // Que la plantilla cumpla el contrato antes de guardarla.
    new C\Documento('X', 1, C\Cliente::existente(1), $objetos, $totalBase);

    file_put_contents("{$destino}/{$fichero}", json_encode([
        'descripcion' => $descripcion,
        'origen' => "{$referencia} de los datos de ejemplo de modelo_presupuestos.sql",
        'totalBase' => $totalBase,
        'lineas' => $lineas,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
    echo "{$fichero}: ", count($lineas), " líneas, total {$totalBase}\n";
}
