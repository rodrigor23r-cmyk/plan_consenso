<?php

namespace Tests\Feature;

use App\Support\Dinero;
use Database\Seeders\FormacionInicialSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Tablas de formación: migraciones + seeder.
 * Ejemplo PRL: Docencia 20 h × 50 + Aula 20 h × 9 + Manual 15 × 8 + Coffee 45 × 4 = 1.480,00.
 */
class FormacionEsquemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FormacionInicialSeeder::class);
    }

    /** Crea lo mínimo del ERP y de formación para tener una edición y una oferta en borrador. */
    private function ofertaPrl(): int
    {
        $cliente = DB::table('empresas')->insertGetId(['razon_social' => 'Cliente '.uniqid()]);
        $proveedor = DB::table('empresas')->insertGetId(['razon_social' => 'Consultora']);
        $persona = DB::table('personas')->insertGetId(['nombre' => 'Ana']);
        $usuario = DB::table('usuarios')->insertGetId([
            'persona_id' => $persona, 'email' => uniqid().'@example.test', 'password' => 'x',
        ]);
        $curso = DB::table('curso_catalogo')->insertGetId([
            'familia_profesional_id' => 21, 'nivel_curso_id' => 0,
            'nombre' => 'PRL básico', 'descripcion' => 'Curso básico de PRL', 'horas' => 20,
        ]);
        $edicion = DB::table('curso_edicion')->insertGetId([
            'curso_catalogo_id' => $curso, 'estado_curso_id' => 1, 'nombre' => 'PRL básico',
            'descripcion' => 'Grupo diciembre', 'fecha_inicio' => '2026-12-01', 'fecha_fin' => '2026-12-03',
            'dias' => 3, 'lugar' => 'Aula Madrid', 'horas' => 20, 'alumnos' => 15,
        ]);
        $oferta = DB::table('oferta')->insertGetId([
            'proveedor_id' => $proveedor, 'cliente_id' => $cliente, 'usuarios_id' => $usuario,
            'propuestas_id' => null, 'encargos_id' => null, 'estado_oferta_id' => 1,
            'numero' => 15, 'descripcion' => 'PRL', 'fecha_alta' => now(), 'anticipo_pago' => 0, 'version' => 1,
        ]);
        foreach ([['Docencia', 1, 20, '50.00'], ['Aula', 1, 20, '9.00'], ['Manual', 3, 15, '8.00'], ['Coffee break', 4, 45, '4.00']] as [$nombre, $unidad, $cantidad, $precio]) {
            $servicio = DB::table('servicio')->insertGetId([
                'unidad_servicio_id' => $unidad, 'nombre' => $nombre, 'descripcion' => 'formación', 'propio' => true,
            ]);
            DB::table('linea_oferta')->insert([
                'curso_edicion_id' => $edicion, 'servicio_id' => $servicio, 'oferta_id' => $oferta,
                'tipo_iva_id' => 4, 'cantidad' => $cantidad, 'detalle' => $nombre,
                'precio_unitario' => $precio, 'vigente' => 1,
            ]);
        }

        return $oferta;
    }

    public function test_el_seeder_carga_los_catalogos(): void
    {
        $this->assertSame(5, DB::table('estado_oferta')->count());
        $this->assertSame(21, (int) DB::table('tipo_iva')->where('nombre', 'general')->value('porcentaje_iva'));
    }

    public function test_el_seeder_se_puede_repetir_con_datos(): void
    {
        $this->ofertaPrl();

        $this->seed(FormacionInicialSeeder::class);

        $this->assertSame(5, DB::table('estado_oferta')->count());
    }

    public function test_una_oferta_en_borrador_no_tiene_propuesta_ni_encargo_y_suma_el_ejemplo(): void
    {
        $oferta = $this->ofertaPrl();

        $total = 0;
        foreach (DB::table('linea_oferta')->where('oferta_id', $oferta)->where('vigente', 1)->get() as $linea) {
            $total += Dinero::multiplicar(Dinero::aCentimos($linea->precio_unitario), $linea->cantidad);
        }

        $this->assertNull(DB::table('oferta')->where('id', $oferta)->value('propuestas_id'));
        $this->assertSame('1480.00', Dinero::aDecimal($total));
    }

    public function test_un_alumno_no_se_matricula_dos_veces_en_la_misma_edicion(): void
    {
        $this->ofertaPrl();
        $edicion = DB::table('curso_edicion')->value('id');
        $alumno = DB::table('alumno')->insertGetId([
            'nombre' => 'Ana', 'apellidos' => 'Pérez', 'direccion' => 'C/ Mayor 1',
            'nif' => '00000000T', 'email' => 'ana@example.test',
        ]);
        $matricula = ['alumno_id' => $alumno, 'curso_edicion_id' => $edicion, 'estado_matricula_id' => 0,
            'fecha_matricula' => now(), 'fecha_pago' => now()];
        DB::table('matriculacion')->insert($matricula);

        $this->expectException(QueryException::class);
        DB::table('matriculacion')->insert($matricula);
    }

    public function test_una_linea_admite_cantidades_con_decimales(): void
    {
        $oferta = $this->ofertaPrl();
        $linea = (array) DB::table('linea_oferta')->where('oferta_id', $oferta)->first();
        unset($linea['id']);
        $linea['cantidad'] = '7.50';
        $id = DB::table('linea_oferta')->insertGetId($linea);

        $this->assertSame(750, Dinero::aCentimos(DB::table('linea_oferta')->where('id', $id)->value('cantidad')));
    }
}
