<?php

namespace Database\Seeders;

use App\Models\CursoCatalogo;
use App\Models\CursoEdicion;
use App\Models\EstadoCurso;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Datos DE PRUEBA del catálogo de cursos (#205): 100 cursos y 100 ediciones.
 *
 * - Cursos CUR-T0001 ... CUR-T0100. La "T" los separa de los códigos provisionales de la migración
 *   (CUR-00001...): no chocan nunca.
 * - Las 100 ediciones son de los 20 primeros cursos, 5 cada uno. Los otros 80 quedan sin ediciones,
 *   así se pueden probar las dos cosas: borrar (sin ediciones) y que no se pueda (con ediciones).
 * - Uno de cada 10 cursos está inactivo.
 *
 * Se puede ejecutar varias veces: no repite lo que ya existe (busca por código).
 * NO va en DatabaseSeeder ni en ninguna migración: son datos de prueba, no datos que el ERP necesite.
 *
 *   php artisan db:seed --class=FormacionDatosPruebaSeeder
 *
 * Solo en una base de datos local de pruebas.
 */
class FormacionDatosPruebaSeeder extends Seeder
{
    private const CURSOS = 100;

    private const CURSOS_CON_EDICIONES = 20;

    private const EDICIONES_POR_CURSO = 5;

    private const TEMAS = [
        'Excel', 'Word', 'Contabilidad', 'Nóminas', 'Atención al cliente', 'Inglés comercial', 'Prevención de riesgos',
        'Primeros auxilios', 'Manipulación de alimentos', 'Carretilla elevadora', 'Marketing digital', 'Redes sociales',
        'Ciberseguridad', 'Programación', 'Bases de datos', 'Liderazgo', 'Gestión del tiempo', 'Igualdad', 'Soldadura',
        'Electricidad básica',
    ];

    /** Familias profesionales y niveles que carga la migración 2026_12_05_100001 (ids reales). */
    private const FAMILIAS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 99];

    private const NIVELES = [1, 2, 3, 99];

    private const HORAS = [10, 20, 30, 40, 60, 80, 100, 120];

    private const LUGARES = ['Aula 1', 'Aula 2', 'Online', 'Sede del cliente'];

    public function run(): void
    {
        DB::transaction(function (): void {
            for ($n = 1; $n <= self::CURSOS; $n++) {
                $curso = $this->curso($n);

                if ($n <= self::CURSOS_CON_EDICIONES && ! $curso->curso_edicions()->exists()) {
                    for ($e = 1; $e <= self::EDICIONES_POR_CURSO; $e++) {
                        $this->edicion($curso, $n, $e);
                    }
                }
            }
        });
    }

    private function curso(int $n): CursoCatalogo
    {
        $tema = self::TEMAS[($n - 1) % count(self::TEMAS)];

        // firstOrCreate: si ya existe un curso con ese código, lo devuelve sin tocarlo.
        return CursoCatalogo::query()->firstOrCreate(
            ['codigo' => sprintf('CUR-T%04d', $n)],
            [
                // El número hace el nombre único (el nombre también es único en el catálogo).
                'nombre' => sprintf('%s (prueba %03d)', $tema, $n),
                'descripcion' => "Curso de prueba de {$tema}. Generado por FormacionDatosPruebaSeeder.",
                'horas' => self::HORAS[($n - 1) % count(self::HORAS)],
                'familia_profesional_id' => self::FAMILIAS[($n - 1) % count(self::FAMILIAS)],
                'nivel_curso_id' => self::NIVELES[($n - 1) % count(self::NIVELES)],
                'activo' => $n % 10 !== 0,
            ],
        );
    }

    private function edicion(CursoCatalogo $curso, int $n, int $e): void
    {
        // Una edición al mes a partir de enero de 2027, desplazada unos días según el curso.
        $inicio = Carbon::create(2027, 1, 11)->addMonthsNoOverflow($e - 1)->addDays($n % 14);
        // Unas 5 horas por día lectivo, como mínimo 1 día.
        $dias = max(1, intdiv($curso->horas, 5));

        CursoEdicion::query()->create([
            'curso_catalogo_id' => $curso->id,
            // estado_curso solo tiene ALTA y BAJA: la quinta edición de cada curso, de baja.
            'estado_curso_id' => $e === self::EDICIONES_POR_CURSO ? EstadoCurso::BAJA : EstadoCurso::ALTA,
            'nombre' => sprintf('%s · edición %d', $curso->codigo, $e),
            'descripcion' => "Edición {$e} de {$curso->nombre}.",
            'fecha_inicio' => $inicio->toDateString(),
            'fecha_fin' => $inicio->copy()->addDays($dias - 1)->toDateString(),
            'dias' => $dias,
            'lugar' => self::LUGARES[($n + $e) % count(self::LUGARES)],
            'horas' => $curso->horas,
            'alumnos' => [10, 12, 15, 20, 25][$e - 1],
        ]);
    }
}
