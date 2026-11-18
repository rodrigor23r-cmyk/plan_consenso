<?php

declare(strict_types=1);

namespace App\Simulador\Formacion;

use App\Contratos\ServicioGeneral\Cliente;
use App\Contratos\ServicioGeneral\Documento;
use App\Contratos\ServicioGeneral\Linea;

/**
 * Monta Documentos del contrato a partir de las plantillas de documentos/*.json.
 *
 * Las plantillas son líneas REALES calculadas por formación (salen de los datos de ejemplo de
 * modelo_presupuestos.sql), así que el ERP recibe exactamente lo que recibirá del módulo de
 * verdad: repartos con 4 decimales, línea de mínimo, recurso cobrado aparte con otro IVA...
 * Cada plantilla lleva una "descripcion" con el caso de negocio que representa.
 */
final class DocumentosDeEjemplo
{
    /** Backend intensivo, 15 alumnos: 11 líneas, 11.100 €; coffee break aparte con IVA reducido. */
    public const BACKEND = 'presupuesto-backend.json';

    /** PRL con 5 alumnos y mínimo de 8: 4 líneas, 960 €, una de ellas de mínimo. */
    public const PRL_MINIMO = 'presupuesto-prl-minimo.json';

    /** Una plaza en la convocatoria abierta de PRL: 1 línea, 120 €. */
    public const PLAZA_PRL = 'pedido-plaza-prl.json';

    public function __construct(private readonly string $carpeta) {}

    public function crear(string $plantilla, string $referencia, int $version, Cliente $cliente, ?string $refExterna = null): Documento
    {
        $datos = json_decode((string) file_get_contents("{$this->carpeta}/{$plantilla}"), true, 512, JSON_THROW_ON_ERROR);

        $lineas = [];
        foreach ($datos['lineas'] as $n => $l) {
            $lineas[] = new Linea(
                $referencia . '/' . ($n + 1),
                $l['agrupacion'],
                $l['concepto'],
                $l['unidad'],
                $l['cantidad'],
                $l['precioUnitario'],
                $l['importe'],
                $l['iva'],
                $l['porcentajeIva'],
            );
        }

        return new Documento($referencia, $version, $cliente, $lineas, $datos['totalBase'], $refExterna);
    }
}
