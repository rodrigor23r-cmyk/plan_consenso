<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de cursos (issue #205): código del curso y si está activo.
 *
 * - codigo: obligatorio, único, de formato libre, como máximo 20 caracteres.
 * - activo: por defecto verdadero. Un curso inactivo sigue en el catálogo, pero no admite ediciones nuevas.
 *
 * Los cursos que ya existen no tienen código, así que se hace en tres pasos:
 * 1. añadir la columna admitiendo nulos;
 * 2. dar a cada curso un código provisional a partir de su id: CUR-00001, CUR-00002...
 *    (no se repite porque el id no se repite; el administrador puede cambiarlo después);
 * 3. hacerla obligatoria y única.
 *
 * Un Schema::table por paso: SQLite (los tests) rehace la tabla en algunos de ellos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curso_catalogo', function (Blueprint $table) {
            $table->string('codigo', 20)->nullable()->after('id')->comment('Código del curso, único');
            $table->boolean('activo')->default(true)->after('horas')->comment('Si admite ediciones nuevas');
        });

        // En PHP y no con CONCAT/LPAD: SQLite no tiene LPAD. sprintf('%05d', 7) = "00007".
        DB::table('curso_catalogo')->whereNull('codigo')->orderBy('id')->select('id')
            ->each(function (object $curso): void {
                DB::table('curso_catalogo')->where('id', $curso->id)
                    ->update(['codigo' => sprintf('CUR-%05d', $curso->id)]);
            });

        Schema::table('curso_catalogo', function (Blueprint $table) {
            $table->string('codigo', 20)->nullable(false)->comment('Código del curso, único')->change();
        });

        Schema::table('curso_catalogo', function (Blueprint $table) {
            $table->unique('codigo', 'curso_catalogo_codigo_unique');
        });
    }

    public function down(): void
    {
        Schema::table('curso_catalogo', function (Blueprint $table) {
            $table->dropUnique('curso_catalogo_codigo_unique');
        });

        Schema::table('curso_catalogo', function (Blueprint $table) {
            $table->dropColumn(['codigo', 'activo']);
        });
    }
};
