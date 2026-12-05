<?php

namespace Tests\Feature;

use App\Models\PermisoAcceso;
use App\Models\Persona;
use App\Models\RolAcceso;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Catálogo de cursos: el comercial (con permiso para ver propuestas) ve, el administrador ve y edita.
 * Los catálogos (familias, niveles, estados) los carga la migración: no hace falta ningún seeder.
 */
class CatalogoCursosTest extends TestCase
{
    use RefreshDatabase;

    private const INFORMATICA = 12; // familia_profesional: IFC

    private const ADMINISTRACION = 3; // familia_profesional: ADG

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
}
