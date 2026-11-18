<?php

declare(strict_types=1);

namespace App\Simulador\Formacion;

/**
 * La "memoria" de formación: qué documentos se han mandado al ERP (con la referencia y la
 * versión que devolvió) y qué eventos ha lanzado el ERP de vuelta.
 *
 * Gracias a él, el listener ComprobarEventosDelErp puede verificar que un PresupuestoAceptado
 * habla de un documento que formación mandó de verdad, y de su última versión.
 *
 * Se guarda en un JSON (storage/app/simulador-formacion.json). Con $fichero = null vive solo en
 * memoria: lo usan --deshacer y las pruebas de contrato. Para empezar de cero, borra el fichero.
 */
final class RegistroSimulador
{
    /** @var array{documentos: array<string, array<string, mixed>>, eventos: list<array<string, mixed>>} */
    private array $datos = ['documentos' => [], 'eventos' => []];

    public function __construct(private readonly ?string $fichero)
    {
        if ($fichero !== null && is_file($fichero)) {
            $this->datos = json_decode((string) file_get_contents($fichero), true, 512, JSON_THROW_ON_ERROR) + $this->datos;
        }
    }

    /** $tipo: 'presupuesto' | 'pedido'. $referencia es la de formación; $ref, la del ERP. */
    public function documento(string $tipo, string $referencia, string $ref, int $version, int $empresaId, string $plantilla): void
    {
        $this->datos['documentos'][$referencia] = [
            'tipo' => $tipo,
            'ref' => $ref,
            'version' => $version,
            'empresaId' => $empresaId,
            'plantilla' => $plantilla,
            'fecha' => date('Y-m-d H:i:s'),
        ];
        $this->guardar();
    }

    /** @return array<string, mixed>|null */
    public function buscar(string $referencia): ?array
    {
        return $this->datos['documentos'][$referencia] ?? null;
    }

    /** @return array{0: string, 1: array<string, mixed>}|null [referencia de formación, documento] */
    public function buscarPorRef(string $ref): ?array
    {
        foreach ($this->datos['documentos'] as $referencia => $documento) {
            if ($documento['ref'] === $ref) {
                return [$referencia, $documento];
            }
        }

        return null;
    }

    /** @return array{0: string, 1: array<string, mixed>}|null el último documento de ese tipo que no está anulado */
    public function ultimo(string $tipo): ?array
    {
        $ultimo = null;
        foreach ($this->datos['documentos'] as $referencia => $documento) {
            if ($documento['tipo'] === $tipo && empty($documento['anulado'])) {
                $ultimo = [$referencia, $documento];
            }
        }

        return $ultimo;
    }

    /** Anota que el ERP ha anulado el documento con esa referencia suya. */
    public function anulado(string $ref): void
    {
        $encontrado = $this->buscarPorRef($ref);
        if ($encontrado !== null) {
            $this->datos['documentos'][$encontrado[0]]['anulado'] = true;
            $this->guardar();
        }
    }

    /** @param list<string> $problemas vacío = el evento cumple el contrato */
    public function evento(string $evento, string $referencia, array $datos, array $problemas): void
    {
        $this->datos['eventos'][] = [
            'evento' => $evento,
            'referencia' => $referencia,
            'datos' => $datos,
            'problemas' => $problemas,
            'fecha' => date('Y-m-d H:i:s'),
        ];
        $this->guardar();
    }

    /** @return array<string, array<string, mixed>> */
    public function documentos(): array
    {
        return $this->datos['documentos'];
    }

    /** @return list<array<string, mixed>> */
    public function eventos(): array
    {
        return $this->datos['eventos'];
    }

    private function guardar(): void
    {
        if ($this->fichero === null) {
            return;
        }
        if (!is_dir(dirname($this->fichero))) {
            mkdir(dirname($this->fichero), 0777, true);
        }
        file_put_contents(
            $this->fichero,
            json_encode($this->datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            LOCK_EX
        );
    }
}
