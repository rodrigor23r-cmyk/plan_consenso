<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\CursoCatalogo;
use App\Models\CursoServicio;
use App\Models\EstadoCurso;
use App\Models\EstadoMatricula;
use App\Models\EstadoOferta;
use App\Models\FamiliaProfesional;
use App\Models\ItinerarioCatalogo;
use App\Models\NivelCurso;
use App\Models\Oferta;
use App\Models\Servicio;
use App\Models\TipoIva;
use App\Models\UnidadServicio;
use App\Support\Dinero;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Tablas de formación: migraciones de #155 + ajustes de #192 (catálogos, columnas, curso_servicio).
 * Ejemplo PRL: Docencia 20 h × 50 + Aula 20 h × 9 + Manual 15 × 8 + Coffee 45 × 4 = 1.480,00.
 */
class FormacionEsquemaIssue131Test extends TestCase
{
    use RefreshDatabase;

    /** Crea lo mínimo del ERP y de formación para tener una edición y una oferta en borrador. */
    private function ofertaPrl(): int
    {
        $cliente = DB::table('empresas')->insertGetId(['razon_social' => 'Cliente '.uniqid()]);
        // En el ERP, proveedor_id es siempre el id de una empresa (como en compras o facturas de proveedor).
        $proveedor = DB::table('empresas')->insertGetId(['razon_social' => 'Consultora '.uniqid()]);
        $persona = DB::table('personas')->insertGetId(['nombre' => 'Ana']);
        $usuario = DB::table('usuarios')->insertGetId([
            'persona_id' => $persona,
            'email' => uniqid().'@example.test',
            'password' => 'x',
        ]);
        $curso = DB::table('curso_catalogo')->insertGetId([
            'codigo' => 'PRL-B',
            'familia_profesional_id' => 21,
            'nivel_curso_id' => 1,
            'nombre' => 'PRL básico',
            'descripcion' => 'Curso básico de PRL',
            'horas' => 20,
        ]);
        $edicion = DB::table('curso_edicion')->insertGetId([
            'curso_catalogo_id' => $curso,
            'estado_curso_id' => EstadoCurso::ALTA,
            'nombre' => 'PRL básico',
            'descripcion' => 'Grupo diciembre',
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-03',
            'dias' => 3, 'lugar' => 'Aula Madrid',
            'horas' => 20, 'alumnos' => 15,
        ]);
        $oferta = DB::table('oferta')->insertGetId([
            'proveedor_id' => $proveedor,
            'cliente_id' => $cliente,
            'usuario_id' => $usuario,
            'propuesta_id' => null,
            'encargo_id' => null,
            'estado_oferta_id' => EstadoOferta::BORRADOR,
            'numero' => 15,
            'descripcion' => 'PRL',
            'fecha_alta' => now(),
            'anticipo_pago' => 0,
            'version' => 1,
        ]);
        // [servicio, unidad, cantidad, precio, IVA, motivo, por consumo]. Los IVA son de ejemplo.
        $lineas = [
            ['Docencia', 1, 20, '50.00', 'exento', 'Exenta, art. 20.Uno.9.º Ley 37/1992', false],
            ['Aula', 1, 20, '9.00', 'general', null, false],
            ['Manual', 3, 15, '8.00', 'superreducido', null, true],
            ['Coffee break', 4, 45, '4.00', 'reducido', null, true],
        ];
        foreach ($lineas as [$nombre, $unidad, $cantidad, $precio, $iva, $motivo, $porConsumo]) {
            $servicio = DB::table('servicio')->insertGetId([
                'unidad_servicio_id' => $unidad,
                'nombre' => $nombre,
                'descripcion' => 'formación',
                'propio' => true,
            ]);
            DB::table('linea_oferta')->insert([
                'curso_edicion_id' => $edicion,
                'servicio_id' => $servicio,
                'oferta_id' => $oferta,
                'tipo_iva_id' => TipoIva::where('codigo', $iva)->value('id'),
                'iva_motivo' => $motivo,
                'cantidad' => $cantidad,
                'detalle' => $nombre,
                'precio_unitario' => $precio,
                'vigente' => true,
                'por_consumo' => $porConsumo,
            ]);
        }

        return $oferta;
    }

    public function test_las_migraciones_cargan_los_catalogos(): void
    {
        // Sin ejecutar ningún seeder: una base de datos recién migrada ya los tiene.
        $this->assertSame(2, EstadoCurso::count());
        $this->assertSame(3, EstadoMatricula::count());
        $this->assertSame(5, EstadoOferta::count());
        $this->assertSame(26, FamiliaProfesional::count());
        $this->assertSame(4, NivelCurso::count());
        $this->assertSame(6, TipoIva::count());
        $this->assertSame(7, UnidadServicio::count());

        $this->assertSame('Agraria', FamiliaProfesional::where('codigo', 'AGA')->value('nombre'));
        $this->assertSame('-', NivelCurso::find(99)->codigo);
        $this->assertSame('BORRADOR', EstadoOferta::find(EstadoOferta::BORRADOR)->codigo);
        $this->assertSame('EN CURSO', EstadoMatricula::find(EstadoMatricula::EN_CURSO)->codigo);
        $this->assertSame('ALTA', EstadoCurso::find(EstadoCurso::ALTA)->codigo);
        $this->assertSame(21, TipoIva::where('codigo', 'general')->value('porcentaje_iva'));
        $this->assertFalse(TipoIva::where('codigo', 'especial')->exists());
    }

    public function test_el_esquema_tiene_los_ajustes_de_la_issue_131(): void
    {
        $this->assertTrue(Schema::hasColumns('oferta', ['usuario_id', 'propuesta_id', 'encargo_id']));
        $this->assertFalse(Schema::hasColumn('oferta', 'usuarios_id'));
        $this->assertTrue(Schema::hasColumn('alumno', 'empresa_id'));
        $this->assertTrue(Schema::hasColumns('linea_oferta', ['por_consumo', 'iva_motivo']));
        $this->assertTrue(Schema::hasTable('curso_servicio'));

        foreach (['oferta', 'linea_oferta', 'alumno', 'curso_catalogo', 'itinerario_curso'] as $tabla) {
            $this->assertFalse(Schema::hasColumn($tabla, 'persona_id_created'), $tabla);
        }

        $personaId = collect(Schema::getColumns('contrato_docencia'))->firstWhere('name', 'persona_id');
        $this->assertTrue($personaId['nullable']);
    }

    public function test_una_oferta_en_borrador_no_tiene_propuesta_ni_encargo_y_suma_el_ejemplo(): void
    {
        $oferta = $this->ofertaPrl();

        $total = 0;
        foreach (DB::table('linea_oferta')->where('oferta_id', $oferta)->where('vigente', true)->get() as $linea) {
            $total += Dinero::multiplicar(Dinero::aCentimos($linea->precio_unitario), $linea->cantidad);
        }

        $this->assertNull(DB::table('oferta')->where('id', $oferta)->value('propuesta_id'));
        $this->assertSame('1480.00', Dinero::aDecimal($total));
    }

    public function test_los_modelos_leen_las_columnas_nuevas(): void
    {
        $oferta = Oferta::findOrFail($this->ofertaPrl());

        $this->assertStringStartsWith('Cliente', $oferta->empresa->razon_social);
        $this->assertStringStartsWith('Consultora', $oferta->proveedor->razon_social);
        $this->assertSame($oferta->usuario_id, $oferta->usuario->id);
        $this->assertNull($oferta->propuesta);
        $this->assertSame('BORRADOR', $oferta->estado_oferta->codigo);
        $this->assertCount(4, $oferta->linea_oferta);

        $manual = $oferta->linea_oferta->firstWhere('detalle', 'Manual');
        $this->assertTrue($manual->por_consumo);
        $this->assertTrue($manual->vigente);
        $this->assertSame('8.00', $manual->precio_unitario);

        $docencia = $oferta->linea_oferta->firstWhere('detalle', 'Docencia');
        $this->assertSame('exento', $docencia->tipo_iva->codigo);
        $this->assertSame('Exenta, art. 20.Uno.9.º Ley 37/1992', $docencia->iva_motivo);

        $empresa = DB::table('empresas')->insertGetId(['razon_social' => 'Empresa del alumno']);
        $alumno = Alumno::create(['empresa_id' => $empresa, 'nombre' => 'Luis', 'apellidos' => 'Gil', 'direccion' => 'C/ Sol 2', 'nif' => '11111111H', 'email' => 'luis@example.test']);
        $this->assertSame('Empresa del alumno', $alumno->empresa->razon_social);
    }

    public function test_un_alumno_no_se_matricula_dos_veces_en_la_misma_edicion(): void
    {
        $this->ofertaPrl();
        $edicion = DB::table('curso_edicion')->value('id');
        $alumno = DB::table('alumno')->insertGetId([
            'nombre' => 'Ana',
            'apellidos' => 'Pérez',
            'direccion' => 'C/ Mayor 1',
            'nif' => '00000000T',
            'email' => 'ana@example.test',
        ]);
        $matricula = [
            'alumno_id' => $alumno,
            'curso_edicion_id' => $edicion,
            'estado_matricula_id' => EstadoMatricula::EN_CURSO,
            'fecha_matricula' => now(),
            'fecha_pago' => now(),
        ];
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

    public function test_un_itinerario_agrupa_varios_cursos(): void
    {
        $prl = CursoCatalogo::create(['codigo' => 'PRL-B', 'familia_profesional_id' => 21, 'nivel_curso_id' => 1, 'nombre' => 'PRL básico', 'descripcion' => 'Prueba', 'horas' => 20]);
        $avanzado = CursoCatalogo::create(['codigo' => 'PRL-A', 'familia_profesional_id' => 21, 'nivel_curso_id' => 2, 'nombre' => 'PRL avanzado', 'descripcion' => 'Prueba', 'horas' => 40]);
        $itinerario = ItinerarioCatalogo::create(['familia_profesional_id' => 21, 'nivel_curso_id' => 2, 'codigo' => 'PRL', 'nombre' => 'Itinerario PRL', 'descripcion' => 'Prueba']);

        $itinerario->curso_catalogos()->attach([$prl->id, $avanzado->id]);

        $this->assertSame(['PRL básico', 'PRL avanzado'], $itinerario->curso_catalogos()->orderBy('curso_catalogo.id')->pluck('nombre')->all());
        $this->assertSame(['Itinerario PRL'], $prl->itinerario_catalogos->pluck('nombre')->all());
    }

    public function test_un_curso_tiene_su_plantilla_de_servicios(): void
    {
        $curso = CursoCatalogo::create(['codigo' => 'IMP3D', 'familia_profesional_id' => 99, 'nivel_curso_id' => 99, 'nombre' => 'Impresión 3D', 'descripcion' => 'Prueba', 'horas' => 50]);
        $docencia = Servicio::create(['unidad_servicio_id' => 1, 'nombre' => 'Docencia', 'descripcion' => 'Prueba', 'propio' => true]);
        $impresora = Servicio::create(['unidad_servicio_id' => 7, 'nombre' => 'Impresora 3D', 'descripcion' => 'Prueba', 'propio' => true]);

        CursoServicio::create(['curso_catalogo_id' => $curso->id, 'servicio_id' => $impresora->id, 'cantidad_defecto' => 5, 'orden' => 2]);
        CursoServicio::create(['curso_catalogo_id' => $curso->id, 'servicio_id' => $docencia->id, 'orden' => 1]);

        $plantilla = $curso->curso_servicios;

        $this->assertSame(['Docencia', 'Impresora 3D'], $plantilla->pluck('servicio.nombre')->all());
        $this->assertNull($plantilla[0]->cantidad_defecto);
        $this->assertSame('5.00', $plantilla[1]->cantidad_defecto);
        $this->assertTrue($plantilla[1]->obligatorio);  // valor por defecto
        $this->assertFalse($plantilla[1]->por_consumo); // valor por defecto

        // Un servicio no puede estar dos veces en el mismo curso.
        $this->expectException(QueryException::class);
        CursoServicio::create(['curso_catalogo_id' => $curso->id, 'servicio_id' => $docencia->id]);
    }
}
