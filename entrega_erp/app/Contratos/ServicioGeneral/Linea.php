<?php

declare(strict_types=1);

// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.

namespace App\Contratos\ServicioGeneral;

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
