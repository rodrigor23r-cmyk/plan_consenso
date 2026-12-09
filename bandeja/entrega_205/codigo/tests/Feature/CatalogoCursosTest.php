<?php

namespace Tests\Feature;

use App\Models\CursoCatalogo;
use App\Models\CursoServicio;
use App\Models\ItinerarioCatalogo;
use App\Models\PermisoAcceso;
use App\Models\Persona;
use App\Models\RolAcceso;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Services\Formacion\CrearCurso;
use Database\Seeders\FormacionDatosPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Catálogo de cursos: el comercial (con permiso para ver propuestas) ve; el administrador ve, da de alta,
 * edita (también activa y desactiva) y borra los cursos que no se han usado (#205).
 * Los catálogos (familias, niveles, estados) los carga la migración: no hace falta ningún seeder.
 */
class CatalogoCursosTest extends TestCase
{
    use RefreshDatabase;

    private const INFORMATICA = 12; // familia_profesional: IFC

    private const ADMINISTRACION = 3; // familia_profesional: ADG

    /** Para que cada curso de prueba tenga un código distinto (T-1, T-2...): es obligatorio y único. */
    private int $ultimoCodigo = 0;

    /**
     * Inicia sesión con un usuario real del rol indicado (los roles los crean las migraciones).
     * $modulos: los permisos "ver" que el rol tiene en la base de datos (lo que se marca en Roles y permisos).
     *
     * @param  list<string>  $modulos
     */
    private function entrarComo(string $rol, array $modulos = [], bool $activo = true): Usuario
    {
        RolAcceso::where('nombre', $rol)->firstOrFail()->permisos()->sync(array_map(
            fn (string $modulo) => PermisoAcceso::firstOrCreate(['modulo' => $modulo, 'accion' => 'ver'])->id,
            $modulos,
        ));
        $persona = Persona::create(['nombre' => 'Prueba '.$rol, 'activo' => true]);
        $usuario = Usuario::create([
            'persona_id' => $persona->id,
            'email' => $rol.'.cursos@example.test',
            'password' => 'ClaveSeguraPruebasCursos1!',
            'rol_acceso_id' => RolAcceso::where('nombre', $rol)->value('id'),
            'activo' => $activo,
        ]);
        $this->actingAs($usuario);

        return $usuario;
    }

    private function curso(string $nombre, array $datos = []): int
    {
        return DB::table('curso_catalogo')->insertGetId($datos + [
            'codigo' => 'T-'.(++$this->ultimoCodigo),
            'familia_profesional_id' => self::INFORMATICA,
            'nivel_curso_id' => 2,
            'nombre' => $nombre,
            'descripcion' => 'Descripción de '.$nombre,
            'horas' => 20,
        ]);
    }

    private function edicion(int $cursoId): void
    {
        DB::table('curso_edicion')->insert([
            'curso_catalogo_id' => $cursoId, 'estado_curso_id' => 1, 'nombre' => 'Edición de enero',
            'descripcion' => 'Primera edición', 'fecha_inicio' => '2027-01-11', 'fecha_fin' => '2027-01-15',
            'dias' => 5, 'lugar' => 'Aula 1', 'horas' => 20, 'alumnos' => 15,
        ]);
    }

    /** Lo que envía el formulario "Editar curso" sin cambiar nada; cada test cambia lo suyo. */
    private function formulario(int $cursoId, array $cambios = []): array
    {
        $curso = DB::table('curso_catalogo')->find($cursoId);

        return $cambios + [
            'codigo' => $curso->codigo,
            'activo' => (string) (int) $curso->activo,
            'nombre' => $curso->nombre,
            'descripcion' => $curso->descripcion,
            'horas' => $curso->horas,
            'familia_profesional_id' => $curso->familia_profesional_id,
            'nivel_curso_id' => $curso->nivel_curso_id,
        ];
    }

    // --- Autenticación y permisos (middleware + Policy) ---

    public function test_sin_sesion_redirige_al_login(): void
    {
        $id = $this->curso('Excel avanzado');

        $this->get(route('formacion.cursos.index'))->assertRedirect(route('login'));
        $this->put(route('formacion.cursos.update', $id), [])->assertRedirect(route('login'));
    }

    public function test_un_rol_sin_acceso_al_catalogo_recibe_403(): void
    {
        $this->entrarComo('logistica');

        $this->get(route('formacion.cursos.index'))->assertForbidden();
    }

    public function test_una_cuenta_desactivada_no_entra(): void
    {
        $this->entrarComo('administrador', activo: false);

        $this->get(route('formacion.cursos.index'))->assertForbidden();
    }

    public function test_el_comercial_ve_el_catalogo_pero_no_lo_edita(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->entrarComo('comercial', ['propuestas']);

        $this->get(route('formacion.cursos.index'))->assertOk()
            ->assertSee('Excel avanzado')
            ->assertSee('Informática y Comunicaciones')
            ->assertSee('NIVEL 2')
            ->assertDontSee(route('formacion.cursos.edit', $id));

        $this->get(route('formacion.cursos.edit', $id))->assertForbidden();
        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, ['nombre' => 'Cambiado']))
            ->assertForbidden();
        $this->assertSame('Excel avanzado', DB::table('curso_catalogo')->where('id', $id)->value('nombre'));
    }

    public function test_un_comercial_sin_permiso_de_propuestas_no_ve_el_catalogo(): void
    {
        // Lo que pasa cuando un administrador se lo retira en Administración → Roles y permisos.
        $this->entrarComo('comercial', ['empresas']);

        $this->get(route('formacion.cursos.index'))->assertForbidden();
    }

    public function test_el_menu_muestra_el_catalogo_solo_a_quien_puede_verlo(): void
    {
        $enlace = 'href="'.route('formacion.cursos.index').'"';

        $this->entrarComo('comercial', ['propuestas']);
        $this->get(route('inicio'))->assertOk()->assertSee($enlace, false);

        $this->entrarComo('logistica');
        $this->get(route('inicio'))->assertOk()->assertDontSee($enlace, false);
    }

    // --- Editar (FormRequest + servicio) ---

    public function test_el_administrador_edita_un_curso(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->entrarComo('administrador');

        $this->get(route('formacion.cursos.index'))->assertOk()->assertSee(route('formacion.cursos.edit', $id));
        $this->get(route('formacion.cursos.edit', $id))->assertOk()->assertSee('value="Excel avanzado"', false);

        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, [
            'nombre' => 'Excel para la gestión', 'horas' => 25, 'familia_profesional_id' => self::ADMINISTRACION, 'nivel_curso_id' => 3,
        ]))->assertRedirect(route('formacion.cursos.index'))
            ->assertSessionHas('exito', 'Curso «Excel para la gestión» guardado.');

        $this->assertDatabaseHas('curso_catalogo', ['id' => $id, 'nombre' => 'Excel para la gestión', 'horas' => 25,
            'familia_profesional_id' => self::ADMINISTRACION, 'nivel_curso_id' => 3]);
    }

    public function test_un_curso_que_no_existe_da_404(): void
    {
        $this->entrarComo('administrador');

        $this->get(route('formacion.cursos.edit', 999))->assertNotFound();
    }

    public function test_los_datos_mal_escritos_no_se_guardan_y_se_explican_en_castellano(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->entrarComo('administrador');

        $this->from(route('formacion.cursos.edit', $id))
            ->put(route('formacion.cursos.update', $id), $this->formulario($id, [
                'nombre' => '', 'horas' => 0, 'familia_profesional_id' => 9999, 'descripcion' => str_repeat('x', 181),
            ]))
            ->assertRedirect(route('formacion.cursos.edit', $id))
            ->assertSessionHasErrors([
                'nombre' => 'Falta el nombre.',
                'horas' => 'Un curso tiene al menos 1 hora.',
                'familia_profesional_id' => 'Elige una familia profesional de la lista.',
                'descripcion' => 'La descripción admite como máximo 180 caracteres.',
            ]);

        $this->assertDatabaseHas('curso_catalogo', ['id' => $id, 'nombre' => 'Excel avanzado', 'horas' => 20]);
    }

    public function test_no_admite_dos_cursos_con_el_mismo_nombre(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->curso('Word básico');
        $this->entrarComo('administrador');

        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, ['nombre' => 'Word básico']))
            ->assertSessionHasErrors(['nombre' => 'Ya existe un curso con ese nombre.']);

        // Guardar el curso con su propio nombre sí se puede: ignore() lo excluye de la comprobación.
        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, ['horas' => 30]))
            ->assertSessionHasNoErrors();
    }

    // --- Regla de negocio (servicio) ---

    public function test_con_ediciones_no_se_cambian_las_horas_y_no_se_guarda_nada(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->edicion($id);
        $this->entrarComo('administrador');

        $this->get(route('formacion.cursos.edit', $id))->assertOk()
            ->assertSee('Este curso tiene 1 edición: sus horas no se pueden cambiar.');

        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, ['horas' => 40, 'nombre' => 'Excel 2027']))
            ->assertSessionHasErrors(['horas' => 'Este curso ya tiene ediciones: sus horas no se pueden cambiar (siguen siendo 20).']);

        // La transacción se ha deshecho entera: tampoco ha cambiado el nombre.
        $this->assertDatabaseHas('curso_catalogo', ['id' => $id, 'nombre' => 'Excel avanzado', 'horas' => 20]);
    }

    public function test_con_ediciones_si_se_cambia_lo_demas(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->edicion($id);
        $this->entrarComo('administrador');

        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, ['nombre' => 'Excel 2027']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('curso_catalogo', ['id' => $id, 'nombre' => 'Excel 2027', 'horas' => 20]);
    }

    // --- Listado: filtros y paginación (servicio de consulta) ---

    public function test_busca_por_nombre_o_descripcion_y_filtra_por_familia(): void
    {
        $this->curso('Excel avanzado');
        $this->curso('Contabilidad básica', ['familia_profesional_id' => self::ADMINISTRACION, 'descripcion' => 'Plan General Contable']);
        $this->entrarComo('comercial', ['propuestas']);

        $this->get(route('formacion.cursos.index', ['q' => 'excel']))->assertOk()
            ->assertSee('Excel avanzado')->assertDontSee('Contabilidad básica');
        $this->get(route('formacion.cursos.index', ['q' => 'Contable']))->assertOk()
            ->assertSee('Contabilidad básica')->assertDontSee('Excel avanzado');
        $this->get(route('formacion.cursos.index', ['familia' => self::ADMINISTRACION]))->assertOk()
            ->assertSee('Contabilidad básica')->assertDontSee('Excel avanzado');
    }

    public function test_un_filtro_no_valido_se_rechaza(): void
    {
        $this->entrarComo('comercial', ['propuestas']);

        $this->get(route('formacion.cursos.index', ['familia' => 9999]))
            ->assertSessionHasErrors(['familia' => 'La familia profesional elegida no existe.']);
    }

    public function test_pagina_de_20_en_20_y_las_paginas_conservan_el_filtro(): void
    {
        foreach (range(1, 21) as $n) {
            $this->curso(sprintf('Curso %02d', $n));
        }
        $this->curso('Otro curso que no encaja', ['familia_profesional_id' => self::ADMINISTRACION]);
        $this->entrarComo('comercial', ['propuestas']);

        $this->get(route('formacion.cursos.index', ['familia' => self::INFORMATICA]))->assertOk()
            ->assertSee('Curso 20')->assertDontSee('Curso 21')
            ->assertSee('familia='.self::INFORMATICA.'&amp;page=2', false);

        $this->get(route('formacion.cursos.index', ['familia' => self::INFORMATICA, 'page' => 2]))->assertOk()
            ->assertSee('Curso 21')->assertDontSee('Curso 20')->assertDontSee('Otro curso que no encaja');
    }

    private function itinerario(int ...$cursos): void
    {
        $itinerario = ItinerarioCatalogo::create(['familia_profesional_id' => self::INFORMATICA, 'nivel_curso_id' => 2,
            'codigo' => 'IT-'.(++$this->ultimoCodigo), 'nombre' => 'Itinerario '.$this->ultimoCodigo, 'descripcion' => 'Prueba']);
        $itinerario->curso_catalogos()->attach($cursos);
    }

    /** Lo que envía el formulario "Nuevo curso" bien rellenado; cada test cambia lo suyo. */
    private function alta(array $cambios = []): array
    {
        return $cambios + [
            'codigo' => 'IFC-EXC-01',
            'activo' => '1',
            'nombre' => 'Excel avanzado',
            'descripcion' => 'Tablas dinámicas y macros',
            'horas' => 20,
            'familia_profesional_id' => self::INFORMATICA,
            'nivel_curso_id' => 2,
        ];
    }

    // --- Alta (#205) ---

    public function test_el_administrador_da_de_alta_un_curso(): void
    {
        $this->entrarComo('administrador');

        $this->get(route('formacion.cursos.index'))->assertOk()->assertSee(route('formacion.cursos.create'));
        // La casilla "Activo" sale marcada: un curso nuevo está activo salvo que se diga lo contrario.
        $this->get(route('formacion.cursos.create'))->assertOk()
            ->assertSee('<input type="hidden" name="activo" value="0">', false)
            ->assertSee('<input type="checkbox" name="activo" value="1" checked>', false);

        $this->post(route('formacion.cursos.store'), $this->alta())
            ->assertRedirect(route('formacion.cursos.index'))
            ->assertSessionHas('exito', 'Curso «Excel avanzado» dado de alta.');

        $this->assertDatabaseHas('curso_catalogo', ['codigo' => 'IFC-EXC-01', 'nombre' => 'Excel avanzado', 'activo' => true,
            'horas' => 20, 'familia_profesional_id' => self::INFORMATICA, 'nivel_curso_id' => 2]);
    }

    public function test_se_puede_dar_de_alta_un_curso_ya_inactivo(): void
    {
        $this->entrarComo('administrador');

        // La casilla sin marcar no se envía: solo llega el campo oculto con 0.
        $this->post(route('formacion.cursos.store'), $this->alta(['activo' => '0']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('curso_catalogo', ['codigo' => 'IFC-EXC-01', 'activo' => false]);
    }

    public function test_el_alta_valida_los_datos_y_lo_explica_en_castellano(): void
    {
        $this->curso('Word básico', ['codigo' => 'IFC-WRD-01']);
        $this->entrarComo('administrador');

        $this->from(route('formacion.cursos.create'))
            ->post(route('formacion.cursos.store'), $this->alta(['codigo' => '', 'descripcion' => '']))
            ->assertRedirect(route('formacion.cursos.create'))
            ->assertSessionHasErrors(['codigo' => 'Falta el código.', 'descripcion' => 'Falta la descripción.']);

        $this->post(route('formacion.cursos.store'), $this->alta(['codigo' => str_repeat('X', 21)]))
            ->assertSessionHasErrors(['codigo' => 'El código admite como máximo 20 caracteres.']);

        $this->post(route('formacion.cursos.store'), $this->alta(['codigo' => 'IFC-WRD-01', 'nombre' => 'Word básico']))
            ->assertSessionHasErrors(['codigo' => 'Ya existe un curso con ese código.', 'nombre' => 'Ya existe un curso con ese nombre.']);

        $sinActivo = $this->alta();
        unset($sinActivo['activo']);
        $this->post(route('formacion.cursos.store'), $sinActivo)
            ->assertSessionHasErrors(['activo' => 'Indica si el curso está activo.']);

        $this->assertSame(1, DB::table('curso_catalogo')->count());
    }

    public function test_un_codigo_repetido_que_se_cuela_lo_frena_la_base_de_datos(): void
    {
        // Simula dos altas a la vez: la segunda ya ha pasado el FormRequest, así que se llama al servicio directamente.
        $this->curso('Word básico', ['codigo' => 'IFC-EXC-01']);

        try {
            app(CrearCurso::class)->crear($this->alta(['nombre' => 'Otro nombre']));
            $this->fail('Debía rechazar el código repetido.');
        } catch (ValidationException $e) {
            $this->assertSame(['codigo' => ['Ya existe un curso con ese código.']], $e->errors());
        }
        $this->assertSame(1, DB::table('curso_catalogo')->count());
    }

    public function test_solo_el_administrador_da_de_alta(): void
    {
        $this->entrarComo('comercial', ['propuestas']);

        $this->get(route('formacion.cursos.index'))->assertOk()->assertDontSee(route('formacion.cursos.create'));
        $this->get(route('formacion.cursos.create'))->assertForbidden();
        $this->post(route('formacion.cursos.store'), $this->alta())->assertForbidden();

        $this->assertSame(0, DB::table('curso_catalogo')->count());
    }

    // --- Activar y desactivar (#205): es editar el curso ---

    public function test_un_curso_esta_activo_por_defecto(): void
    {
        // Como los cursos que ya existían al aplicar la migración: sin decir nada, quedan activos.
        $id = $this->curso('Excel avanzado');

        $this->assertTrue(CursoCatalogo::findOrFail($id)->activo);
    }

    public function test_el_administrador_desactiva_y_reactiva_un_curso(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->entrarComo('administrador');

        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, ['activo' => '0']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('curso_catalogo', ['id' => $id, 'activo' => false]);
        // La etiqueta exacta: la palabra suelta también está en el filtro ("Inactivos").
        $this->get(route('formacion.cursos.index'))->assertSee('data-erp-tone="neutral">Inactivo</span>', false);
        $this->get(route('formacion.cursos.edit', $id))
            ->assertSee('<input type="checkbox" name="activo" value="1" >', false);

        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, ['activo' => '1']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('curso_catalogo', ['id' => $id, 'activo' => true]);
        $this->get(route('formacion.cursos.index'))->assertDontSee('data-erp-tone="neutral">Inactivo</span>', false);
    }

    public function test_editar_cambia_el_codigo_pero_no_admite_uno_repetido(): void
    {
        $id = $this->curso('Excel avanzado', ['codigo' => 'CUR-00001']);
        $this->curso('Word básico', ['codigo' => 'IFC-WRD-01']);
        $this->entrarComo('administrador');

        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, ['codigo' => 'IFC-WRD-01']))
            ->assertSessionHasErrors(['codigo' => 'Ya existe un curso con ese código.']);

        $this->put(route('formacion.cursos.update', $id), $this->formulario($id, ['codigo' => 'IFC-EXC-01']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('curso_catalogo', ['id' => $id, 'codigo' => 'IFC-EXC-01']);
    }

    public function test_un_curso_inactivo_no_admite_ediciones_nuevas(): void
    {
        // Aún no hay pantalla de ediciones: se prueba lo que usará su servicio cuando exista.
        $activo = $this->curso('Excel avanzado');
        $inactivo = $this->curso('Word básico', ['activo' => false]);

        $this->assertTrue(CursoCatalogo::findOrFail($activo)->admiteEdicionesNuevas());
        $this->assertFalse(CursoCatalogo::findOrFail($inactivo)->admiteEdicionesNuevas());
        $this->assertSame([$activo], CursoCatalogo::query()->activos()->pluck('id')->all());
    }

    // --- Borrar (#205): solo si no se ha usado ---

    public function test_borra_un_curso_sin_usar_y_su_plantilla_de_servicios(): void
    {
        $id = $this->curso('Excel avanzado');
        $otro = $this->curso('Word básico');
        $docencia = Servicio::create(['unidad_servicio_id' => 1, 'nombre' => 'Docencia', 'descripcion' => 'Prueba', 'propio' => true]);
        CursoServicio::create(['curso_catalogo_id' => $id, 'servicio_id' => $docencia->id, 'orden' => 1]);
        CursoServicio::create(['curso_catalogo_id' => $otro, 'servicio_id' => $docencia->id, 'orden' => 1]);
        $this->entrarComo('administrador');

        $this->delete(route('formacion.cursos.destroy', $id))
            ->assertRedirect(route('formacion.cursos.index'))
            ->assertSessionHas('exito', 'Curso «Excel avanzado» borrado.');

        $this->assertDatabaseMissing('curso_catalogo', ['id' => $id]);
        $this->assertDatabaseMissing('curso_servicio', ['curso_catalogo_id' => $id]);
        // La plantilla de los demás cursos no se toca.
        $this->assertDatabaseHas('curso_servicio', ['curso_catalogo_id' => $otro]);
    }

    public function test_no_borra_un_curso_con_ediciones(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->edicion($id);
        $this->edicion($id);
        $this->entrarComo('administrador');

        $this->from(route('formacion.cursos.index'))->delete(route('formacion.cursos.destroy', $id))
            ->assertRedirect(route('formacion.cursos.index'))
            ->assertSessionHasErrors(['curso' => 'No se puede borrar «Excel avanzado»: tiene 2 ediciones. Si no quieres que se use más, desactívalo.']);

        $this->assertDatabaseHas('curso_catalogo', ['id' => $id]);
    }

    public function test_no_borra_un_curso_que_forma_parte_de_un_itinerario(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->itinerario($id);
        $this->entrarComo('administrador');

        $this->delete(route('formacion.cursos.destroy', $id))
            ->assertSessionHasErrors(['curso' => 'No se puede borrar «Excel avanzado»: forma parte de 1 itinerario. Si no quieres que se use más, desactívalo.']);

        $this->assertDatabaseHas('curso_catalogo', ['id' => $id]);
    }

    public function test_si_tiene_ediciones_e_itinerarios_da_los_dos_motivos(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->edicion($id);
        $this->itinerario($id);
        $this->itinerario($id);
        $this->entrarComo('administrador');

        $this->delete(route('formacion.cursos.destroy', $id))
            ->assertSessionHasErrors(['curso' => 'No se puede borrar «Excel avanzado»: tiene 1 edición y forma parte de 2 itinerarios. Si no quieres que se use más, desactívalo.']);

        $this->assertDatabaseHas('curso_catalogo', ['id' => $id]);
    }

    public function test_solo_el_administrador_borra(): void
    {
        $id = $this->curso('Excel avanzado');
        $this->entrarComo('comercial', ['propuestas']);

        $this->get(route('formacion.cursos.index'))->assertOk()->assertDontSee('Borrar');
        $this->delete(route('formacion.cursos.destroy', $id))->assertForbidden();

        $this->assertDatabaseHas('curso_catalogo', ['id' => $id]);
    }

    // --- Listado (#205): código, estado y filtro ---

    public function test_busca_tambien_por_codigo(): void
    {
        $this->curso('Excel avanzado', ['codigo' => 'IFC-EXC-01']);
        $this->curso('Contabilidad básica', ['codigo' => 'ADG-CON-01']);
        $this->entrarComo('comercial', ['propuestas']);

        $this->get(route('formacion.cursos.index', ['q' => 'exc-01']))->assertOk()
            ->assertSee('IFC-EXC-01')->assertSee('Excel avanzado')->assertDontSee('Contabilidad básica');
    }

    public function test_filtra_activos_inactivos_o_todos(): void
    {
        $this->curso('Excel avanzado');
        $this->curso('Word básico', ['activo' => false]);
        $this->entrarComo('comercial', ['propuestas']);

        $this->get(route('formacion.cursos.index'))->assertOk()
            ->assertSee('Excel avanzado')->assertSee('Word básico');
        $this->get(route('formacion.cursos.index', ['activo' => '1']))->assertOk()
            ->assertSee('Excel avanzado')->assertDontSee('Word básico');
        // "0" es falsy en PHP: este caso comprueba que no se pierde por el camino.
        $this->get(route('formacion.cursos.index', ['activo' => '0']))->assertOk()
            ->assertSee('Word básico')->assertDontSee('Excel avanzado');

        $this->get(route('formacion.cursos.index', ['activo' => 'quizas']))
            ->assertSessionHasErrors(['activo' => 'Elige activos, inactivos o todos.']);
    }

    public function test_el_menu_agrupa_el_catalogo_en_formacion(): void
    {
        $this->entrarComo('comercial', ['propuestas']);

        // En otra pantalla, el submenú Formación sale cerrado; en la del catálogo, abierto.
        $this->get(route('inicio'))->assertOk()
            ->assertSee('<details class="nav-group" >', false)
            ->assertSee('<summary><span>🎓</span> Formación</summary>', false);
        $this->get(route('formacion.cursos.index'))->assertOk()
            ->assertSee('<details class="nav-group"  open >', false);
    }

    // --- Datos de prueba (seeder, #205) ---

    public function test_el_seeder_de_prueba_crea_100_cursos_y_100_ediciones_sin_duplicar(): void
    {
        // En la base de datos de los tests (SQLite en memoria), nunca en la local.
        $this->seed(FormacionDatosPruebaSeeder::class);
        $this->seed(FormacionDatosPruebaSeeder::class); // la segunda vez no añade nada

        $this->assertSame(100, DB::table('curso_catalogo')->where('codigo', 'like', 'CUR-T%')->count());
        $this->assertSame(100, DB::table('curso_edicion')->count());
        $this->assertSame(20, DB::table('curso_edicion')->distinct()->count('curso_catalogo_id'));
        $this->assertSame(10, DB::table('curso_catalogo')->where('activo', false)->count());
        // Las fechas tienen sentido: ninguna edición acaba antes de empezar.
        $this->assertSame(0, DB::table('curso_edicion')->whereColumn('fecha_fin', '<', 'fecha_inicio')->count());
    }
}
