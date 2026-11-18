<?php

declare(strict_types=1);

/*
 * Prueba el núcleo del simulador (entrega_erp/app/Simulador) sin Laravel ni BD, contra dos ERP
 * falsos: uno que cumple el contrato (no debe haber fallos) y otro que lo incumple en todo
 * (el simulador debe detectar cada incumplimiento).
 * Uso (desde la raíz de plan_consenso; antes, php herramientas/partir_contrato.php):
 *     php herramientas/prueba_simulador.php
 */

$app = $argv[1] ?? dirname(__DIR__) . '/entrega_erp/app';
spl_autoload_register(function (string $clase) use ($app): void {
    if (str_starts_with($clase, 'App\\')) {
        $fichero = $app . '/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
        if (is_file($fichero)) {
            require $fichero;
        }
    }
});

use App\Contratos\ServicioGeneral as C;
use App\Simulador\Formacion\DocumentosDeEjemplo;
use App\Simulador\Formacion\Entorno;
use App\Simulador\Formacion\RegistroSimulador;
use App\Simulador\Formacion\SimuladorFormacion;

/** ERP falso. Con $cumple = false incumple el contrato en todo lo que el simulador comprueba. */
final class ErpFalso implements C\ServicioGeneral
{
    public array $empresas = [1 => ['nif' => 'B00000001']];
    public array $presupuestos = [];   // referencia => ref
    public array $mandados = [];       // refs ya mandadas al cliente
    public array $anulados = [];
    private int $n = 0;

    public function __construct(private bool $cumple) {}

    public function registrarPresupuesto(C\Documento $p): string
    {
        if ($p->refExterna === null) {
            if (isset($this->presupuestos[$p->referencia]) && $this->cumple) {
                throw new RuntimeException("{$p->referencia} ya está registrado");
            }
            $ref = $this->cumple ? 'PRE-FALSO-' . ++$this->n : str_repeat('PRESUPUESTO-LARGUISIMO-', 2) . ++$this->n;

            return $this->presupuestos[$p->referencia] = $ref;
        }
        if (in_array($p->refExterna, $this->mandados, true) && $this->cumple) {
            throw new C\PresupuestoBloqueado("{$p->refExterna} ya se mandó al cliente");
        }

        return $this->cumple ? $p->refExterna : 'PRE-OTRA-' . ++$this->n;
    }

    public function registrarPedido(C\Documento $p): C\PedidoRegistrado
    {
        $id = $p->cliente->empresaId;
        if ($id === null) {
            $existente = array_search($p->cliente->nif, array_map(fn ($e) => $e['nif'], $this->empresas), true);
            if ($existente !== false && $this->cumple) {
                $id = $existente;
            } else {
                $id = max(array_keys($this->empresas)) + 1;
                $this->empresas[$id] = ['nif' => $p->cliente->nif];
            }
        }

        return new C\PedidoRegistrado('PED-FALSO-' . ++$this->n, $this->cumple ? $id : $id + 1000);
    }

    public function anular(string $refExterna, string $motivo): void
    {
        $this->anulados[$refExterna] = $motivo;
    }
}

final class EntornoDePrueba implements Entorno
{
    public array $eventos = [];
    public array $salida = [];

    public function __construct(private ErpFalso $erp) {}

    public function enTransaccion(callable $paso): mixed { return $paso(); }
    public function lanzar(object $evento): void { $this->eventos[] = $evento; }
    public function existeEmpresa(int $id): bool { return isset($this->erp->empresas[$id]); }
    public function informar(string $nivel, string $mensaje): void { $this->salida[] = str_pad(strtoupper($nivel), 6) . " {$mensaje}"; }
}

$documentos = new DocumentosDeEjemplo("{$app}/Simulador/Formacion/documentos");
$errores = 0;
$esperar = function (bool $condicion, string $que) use (&$errores): void {
    echo ($condicion ? '  ✓ ' : '  ✗ ') . $que . "\n";
    $errores += $condicion ? 0 : 1;
};

echo "== ERP que CUMPLE el contrato\n";
$erp = new ErpFalso(true);
$entorno = new EntornoDePrueba($erp);
$registro = new RegistroSimulador(null);
$s = new SimuladorFormacion($erp, $documentos, $registro, $entorno, 'PRUEBA');
$s->todo(1);
$ref = $registro->buscar('SIM-PRUEBA-COT1')['ref'];
$s->hitos();                       // usa el último presupuesto del registro
$s->hitos($ref, cancelar: true);
$erp->mandados[] = $ref;
$s->bloqueo($ref);
echo '  ', implode("\n  ", $entorno->salida), "\n";
$esperar($s->fallos() === [], 'sin fallos (' . count($entorno->salida) . ' líneas de salida)');
$esperar(count($erp->anulados) === 2, '2 anulaciones: ' . implode(', ', array_keys($erp->anulados)));
$esperar(array_map(fn ($e) => (new ReflectionClass($e))->getShortName(), $entorno->eventos) === ['EdicionIniciada', 'EdicionFinalizada', 'EdicionIniciada', 'EdicionCancelada'], '4 avisos de hitos en orden');
$esperar($registro->buscar('SIM-PRUEBA-COT1')['version'] === 2, 'el registro sabe que la última versión de COT1 es la 2');
$esperar($entorno->eventos[0]->presupuestoRef === $ref && $entorno->eventos[0]->referencia === 'SIM-PRUEBA-COT1', 'los avisos llevan presupuestoRef y referencia correctas');

echo "== ERP que INCUMPLE el contrato\n";
$erp = new ErpFalso(false);
$entorno = new EntornoDePrueba($erp);
$s = new SimuladorFormacion($erp, $documentos, new RegistroSimulador(null), $entorno, 'MALO');
$s->presupuesto(1);
$s->pedido();
$s->bloqueo();
foreach ($s->fallos() as $f) {
    echo "    · {$f}\n";
}
$detecta = fn (string $texto) => count(array_filter($s->fallos(), fn ($f) => str_contains($f, $texto))) > 0;
$esperar($detecta('pasa de 40 caracteres'), 'detecta una referencia de más de 40 caracteres');
$esperar($detecta('La versión 2 devolvió'), 'detecta que la versión 2 cambia de referencia');
$esperar($detecta('Alta repetida') && $detecta('no lanzó nada'), 'detecta un alta repetida que no falla');
$esperar($detecta('que no existe en empresas'), 'detecta un empresaId inexistente');
$esperar($detecta('Creó otra ficha'), 'detecta la ficha duplicada de un particular');
$esperar($detecta('se esperaba PresupuestoBloqueado'), 'detecta que no bloquea un presupuesto mandado');

echo "== Registro en fichero\n";
$fichero = sys_get_temp_dir() . '/simulador-prueba-' . getmypid() . '.json';
$r = new RegistroSimulador($fichero);
$r->documento('presupuesto', 'SIM-X-COT1', 'PRE-1', 1, 7, DocumentosDeEjemplo::BACKEND);
$r->evento('PresupuestoAceptado', 'SIM-X-COT1', ['version' => 1], []);
$leido = new RegistroSimulador($fichero);
$esperar($leido->buscarPorRef('PRE-1')[0] === 'SIM-X-COT1' && count($leido->eventos()) === 1, 'se guarda y se vuelve a leer');
unlink($fichero);

echo $errores === 0 ? "TODO CORRECTO\n" : "{$errores} ERRORES\n";
exit($errores === 0 ? 0 : 1);
