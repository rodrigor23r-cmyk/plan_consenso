<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contratos\ServicioGeneral\ServicioGeneral;
use App\Simulador\Formacion\DocumentosDeEjemplo;
use App\Simulador\Formacion\EntornoLaravel;
use App\Simulador\Formacion\RegistroSimulador;
use App\Simulador\Formacion\SimuladorFormacion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * SIMULADOR TEMPORAL del módulo de formación (ver LEEME del paquete).
 * Se borra, con app/Simulador y app/Listeners/ComprobarEventosDelErp.php, cuando formación
 * esté en este repositorio.
 */
final class SimularFormacion extends Command
{
    private const ESCENARIOS = ['todo', 'presupuesto', 'minimo', 'pedido', 'anular', 'hitos', 'cancelacion', 'bloqueo', 'registro'];

    protected $signature = 'formacion:simular
        {escenario=todo : todo | presupuesto | minimo | pedido | anular | hitos | cancelacion | bloqueo | registro}
        {--empresa= : empresas.id del cliente de los presupuestos (por defecto, la primera activa)}
        {--ref= : referencia del ERP para hitos, cancelacion, bloqueo o anular (por defecto, la última simulada)}
        {--deshacer : lo ejecuta en una transacción y la deshace al final: no queda nada en la BD}';

    protected $description = 'Hace de módulo de formación: llama a ServicioGeneral y lanza sus avisos, comprobando el contrato';

    public function handle(): int
    {
        $escenario = (string) $this->argument('escenario');
        $fichero = storage_path('app/simulador-formacion.json');

        if (!in_array($escenario, self::ESCENARIOS, true)) {
            $this->components->error("Escenario «{$escenario}» desconocido. Usa uno de: " . implode(', ', self::ESCENARIOS));

            return self::INVALID;
        }
        if ($escenario === 'registro') {
            $this->mostrarRegistro(new RegistroSimulador($fichero));

            return self::SUCCESS;
        }
        if (!$this->laravel->bound(ServicioGeneral::class)) {
            $this->components->error('No hay implementación de ServicioGeneral. Regístrala en AppServiceProvider::register():');
            $this->line('    $this->app->bind(\App\Contratos\ServicioGeneral\ServicioGeneral::class, TuImplementacion::class);');

            return self::FAILURE;
        }

        $deshacer = (bool) $this->option('deshacer');
        $ref = $this->option('ref') !== null ? (string) $this->option('ref') : null;
        $registro = new RegistroSimulador($deshacer ? null : $fichero);
        $simulador = new SimuladorFormacion(
            $this->laravel->make(ServicioGeneral::class),
            new DocumentosDeEjemplo(app_path('Simulador/Formacion/documentos')),
            $registro,
            new EntornoLaravel(fn (string $nivel, string $mensaje) => $this->escribir($nivel, $mensaje)),
        );

        $empresaId = null;
        if (in_array($escenario, ['todo', 'presupuesto', 'minimo'], true)) {
            $empresaId = $this->option('empresa') !== null
                ? (int) $this->option('empresa')
                : DB::table('empresas')->where('activo', true)->orderBy('id')->value('id');
            if ($empresaId === null) {
                $this->components->error('No hay ninguna empresa activa: crea una o usa --empresa=<id>.');

                return self::FAILURE;
            }
        }

        if ($deshacer) {
            DB::beginTransaction();
        }
        try {
            match ($escenario) {
                'todo' => $simulador->todo((int) $empresaId),
                'presupuesto' => $simulador->presupuesto((int) $empresaId),
                'minimo' => $simulador->minimo((int) $empresaId),
                'pedido' => $simulador->pedido(),
                'anular' => $simulador->anular($this->aAnular($ref, $registro)),
                'hitos' => $simulador->hitos($ref),
                'cancelacion' => $simulador->hitos($ref, cancelar: true),
                'bloqueo' => $simulador->bloqueo($ref),
            };
        } finally {
            if ($deshacer) {
                DB::rollBack();
                $this->newLine();
                $this->components->warn('--deshacer: transacción deshecha, no ha quedado nada en la base de datos.');
            }
        }

        $this->newLine();
        if ($simulador->fallos() === []) {
            $this->components->info('Todo cumple el contrato.');
            if (!$deshacer && in_array($escenario, ['todo', 'presupuesto'], true)) {
                $this->line('  Siguiente: acepta en el ERP el presupuesto SIM-…-COT1 y ejecuta «formacion:simular hitos».');
            }

            return self::SUCCESS;
        }
        $this->components->error(count($simulador->fallos()) . ' comprobación(es) no cumplen el contrato:');
        $this->components->bulletList($simulador->fallos());

        return self::FAILURE;
    }

    /** @return array<string, string> */
    private function aAnular(?string $ref, RegistroSimulador $registro): array
    {
        $ref ??= $registro->ultimo('pedido')[1]['ref'] ?? null;

        return $ref === null ? [] : [$ref => 'Simulación: anulación pedida por formación'];
    }

    private function escribir(string $nivel, string $mensaje): void
    {
        if ($nivel === 'titulo') {
            $this->newLine();
            $this->line("  <fg=cyan;options=bold>{$mensaje}</>");

            return;
        }
        $this->components->twoColumnDetail(
            $mensaje,
            $nivel === 'ok' ? '<fg=green;options=bold>OK</>' : '<fg=red;options=bold>FALLO</>',
        );
    }

    private function mostrarRegistro(RegistroSimulador $registro): void
    {
        $this->components->info('Documentos que el simulador ha mandado al ERP');
        $this->table(
            ['Referencia formación', 'Tipo', 'Referencia ERP', 'Versión', 'empresa_id', 'Plantilla', 'Fecha'],
            array_map(
                fn (string $referencia, array $d) => [$referencia, $d['tipo'], $d['ref'], $d['version'], $d['empresaId'], $d['plantilla'], $d['fecha']],
                array_keys($registro->documentos()),
                $registro->documentos(),
            ),
        );
        $this->components->info('Eventos del ERP recibidos por formación');
        $this->table(
            ['Fecha', 'Evento', 'Referencia', 'Resultado'],
            array_map(
                fn (array $e) => [$e['fecha'], $e['evento'], $e['referencia'], $e['problemas'] === [] ? 'correcto' : implode('; ', $e['problemas'])],
                $registro->eventos(),
            ),
        );
        $this->line('  Fichero: storage/app/simulador-formacion.json (bórralo para empezar de cero).');
    }
}
