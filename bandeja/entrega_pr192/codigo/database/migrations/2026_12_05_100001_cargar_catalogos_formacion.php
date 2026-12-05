<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Datos fijos de los catálogos de formación (issue #131).
 *
 * Van en una migración, no en un seeder: instalar.ps1, actualizar.ps1, Docker y el CI
 * solo ejecutan `migrate`. Los ids son fijos porque el código los usa
 * (EstadoOferta::BORRADOR = 1, EstadoMatricula::EN_CURSO = 1...).
 *
 * Funciona en cualquier base de datos:
 * - recién creada (tablas vacías): inserta todo;
 * - donde alguien ejecutó el antiguo FormacionInicialSeeder (ids distintos y el 5 % "especial"):
 *   borra solo las filas que no coinciden y añade las que faltan. Si una fila que hay que borrar
 *   ya se usa en otra tabla, la clave foránea lo impide y la migración entera se deshace.
 *
 * tipo_iva usa los mismos códigos y porcentajes que el ERP (App\Enums\TratamientoIva).
 * Comercial lee esta tabla (FiscalidadPropuesta::opciones()): si un código coincide
 * con otro porcentaje, ese tratamiento deja de ofrecerse en las propuestas.
 */
return new class extends Migration
{
    private const CATALOGOS = [
        'estado_curso' => [
            ['id' => 1, 'codigo' => 'ALTA'],
            ['id' => 2, 'codigo' => 'BAJA'],
        ],
        'estado_matricula' => [
            ['id' => 1, 'codigo' => 'EN CURSO'],
            ['id' => 2, 'codigo' => 'ACEPTADA'],
            ['id' => 3, 'codigo' => 'CANCELADA'],
        ],
        'estado_oferta' => [
            ['id' => 1, 'codigo' => 'BORRADOR'],
            ['id' => 2, 'codigo' => 'ENVIADO'],
            ['id' => 3, 'codigo' => 'ACEPTADO'],
            ['id' => 4, 'codigo' => 'RECHAZADO'],
            ['id' => 5, 'codigo' => 'SUSTITUIDO'],
        ],
        'familia_profesional' => [
            ['id' => 1, 'codigo' => 'AGA', 'nombre' => 'Agraria'],
            ['id' => 2, 'codigo' => 'AFD', 'nombre' => 'Actividades Físicas y Deportivas'],
            ['id' => 3, 'codigo' => 'ADG', 'nombre' => 'Administración y Gestión'],
            ['id' => 4, 'codigo' => 'ARG', 'nombre' => 'Artes Gráficas'],
            ['id' => 5, 'codigo' => 'ART', 'nombre' => 'Artes y Artesanías'],
            ['id' => 6, 'codigo' => 'COM', 'nombre' => 'Comercio y Marketing'],
            ['id' => 7, 'codigo' => 'EOC', 'nombre' => 'Edificación y Obra Civil'],
            ['id' => 8, 'codigo' => 'ELE', 'nombre' => 'Electricidad y Electrónica'],
            ['id' => 9, 'codigo' => 'ENA', 'nombre' => 'Energía y Agua'],
            ['id' => 10, 'codigo' => 'FME', 'nombre' => 'Fabricación Mecánica'],
            ['id' => 11, 'codigo' => 'HOT', 'nombre' => 'Hostelería y Turismo'],
            ['id' => 12, 'codigo' => 'IFC', 'nombre' => 'Informática y Comunicaciones'],
            ['id' => 13, 'codigo' => 'IMA', 'nombre' => 'Instalación y Mantenimiento'],
            ['id' => 14, 'codigo' => 'IMP', 'nombre' => 'Imagen Personal'],
            ['id' => 15, 'codigo' => 'IMS', 'nombre' => 'Imagen y Sonido'],
            ['id' => 16, 'codigo' => 'INA', 'nombre' => 'Industrias Alimentarias'],
            ['id' => 17, 'codigo' => 'MAM', 'nombre' => 'Madera, Mueble y Corcho'],
            ['id' => 18, 'codigo' => 'MAP', 'nombre' => 'Marítimo-Pesquera'],
            ['id' => 19, 'codigo' => 'QUI', 'nombre' => 'Química'],
            ['id' => 20, 'codigo' => 'SAN', 'nombre' => 'Sanidad'],
            ['id' => 21, 'codigo' => 'SEA', 'nombre' => 'Seguridad y Medio Ambiente'],
            ['id' => 22, 'codigo' => 'SSC', 'nombre' => 'Servicios Socioculturales y a la Comunidad'],
            ['id' => 23, 'codigo' => 'TCP', 'nombre' => 'Textil, Confección y Piel'],
            ['id' => 24, 'codigo' => 'TMV', 'nombre' => 'Transporte y Mantenimiento de Vehículos'],
            ['id' => 25, 'codigo' => 'VIC', 'nombre' => 'Vidrio y Cerámica'],
            ['id' => 99, 'codigo' => '-', 'nombre' => 'Otros'],
        ],
        'nivel_curso' => [
            ['id' => 1, 'codigo' => 'NIVEL 1'],
            ['id' => 2, 'codigo' => 'NIVEL 2'],
            ['id' => 3, 'codigo' => 'NIVEL 3'],
            ['id' => 99, 'codigo' => '-'],
        ],
        // Los códigos de App\Enums\TratamientoIva. El id 5 no se usa: era el 5 % "especial"
        // del seeder antiguo, y un id no se reutiliza con otro significado.
        'tipo_iva' => [
            ['id' => 1, 'codigo' => 'general', 'porcentaje_iva' => 21],
            ['id' => 2, 'codigo' => 'reducido', 'porcentaje_iva' => 10],
            ['id' => 3, 'codigo' => 'superreducido', 'porcentaje_iva' => 4],
            ['id' => 4, 'codigo' => 'exento', 'porcentaje_iva' => 0],
            ['id' => 6, 'codigo' => 'tipo_cero', 'porcentaje_iva' => 0],
            ['id' => 7, 'codigo' => 'no_sujeto', 'porcentaje_iva' => 0],
        ],
        'unidad_servicio' => [
            ['id' => 1, 'codigo' => 'hora'],
            ['id' => 2, 'codigo' => 'dia'],
            ['id' => 3, 'codigo' => 'alumno'],
            ['id' => 4, 'codigo' => 'alumno_dia'],
            ['id' => 5, 'codigo' => 'alumno_hora'],
            ['id' => 6, 'codigo' => 'grupo'],
            ['id' => 7, 'codigo' => 'ud'],
        ],
    ];

    public function up(): void
    {
        // Todo o nada: si una tabla falla, no queda ningún catálogo a medias.
        DB::transaction(function (): void {
            foreach (self::CATALOGOS as $tabla => $filas) {
                $this->dejarIgual($tabla, $filas);
            }
        });
    }

    public function down(): void
    {
        // Vacía los catálogos. Si ya hay ofertas, cursos o matrículas que los usan,
        // la clave foránea lo impide: así no se pierden datos.
        DB::transaction(function (): void {
            foreach (array_keys(self::CATALOGOS) as $tabla) {
                DB::table($tabla)->delete();
            }
        });
    }

    /** Deja la tabla exactamente con estas filas, sin tocar las que ya están bien. */
    private function dejarIgual(string $tabla, array $filas): void
    {
        $deseadas = [];
        foreach ($filas as $fila) {
            $deseadas[$fila['id']] = $fila;
        }

        // 1. Borrar lo que sobra o es distinto (por ejemplo, el id 0 o el 5 % del seeder antiguo).
        foreach (DB::table($tabla)->get() as $actual) {
            $actual = (array) $actual;
            $deseada = $deseadas[(int) $actual['id']] ?? null;
            if ($deseada === null || ! $this->iguales($actual, $deseada)) {
                DB::table($tabla)->where('id', $actual['id'])->delete();
            }
        }

        // 2. Insertar lo que falta. Lo que queda en la tabla ya es correcto: no hay choques con los UNIQUE.
        $existentes = DB::table($tabla)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $faltan = array_values(array_diff_key($deseadas, array_flip($existentes)));
        if ($faltan !== []) {
            DB::table($tabla)->insert($faltan);
        }
    }

    /** Compara como texto: MySQL puede devolver los números como string ("21"). */
    private function iguales(array $actual, array $deseada): bool
    {
        foreach ($deseada as $columna => $valor) {
            if ((string) ($actual[$columna] ?? '') !== (string) $valor) {
                return false;
            }
        }

        return true;
    }
};
