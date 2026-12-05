<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajustes del modelo de formación (issue #131), sobre las tablas que creó el PR #155.
 *
 * Las migraciones de #155 ya están en `main` y se han ejecutado en otras bases de datos:
 * no se editan. Cada cambio va aquí, con su vuelta atrás en down().
 *
 * - Claves foráneas en singular, como el resto del ERP (usuario_id, propuesta_id...).
 * - Fuera persona_id_created y persona_id_updated: el ERP no usa esas columnas.
 * - linea_oferta: por_consumo (se factura según la cantidad real) e iva_motivo
 *   (el ERP exige el motivo cuando el IVA es exento, tipo cero o no sujeto).
 * - contrato_docencia.persona_id admite nulos.
 */
return new class extends Migration
{
    /** Tablas de #155 con persona_id_created y persona_id_updated. */
    private const CON_AUTORIA = [
        'oferta', 'curso_catalogo', 'servicio', 'curso_edicion', 'linea_oferta', 'contrato_docencia',
        'alumno', 'material', 'matriculacion', 'itinerario_catalogo', 'itinerario_curso',
    ];

    public function up(): void
    {
        // Un Schema::table por operación: SQLite (los tests) rehace la tabla en algunas de ellas.
        Schema::table('oferta', function (Blueprint $table) {
            $table->renameColumn('usuarios_id', 'usuario_id');
            $table->renameColumn('propuestas_id', 'propuesta_id');
            $table->renameColumn('encargos_id', 'encargo_id');
        });

        Schema::table('alumno', function (Blueprint $table) {
            $table->renameColumn('empresas_id', 'empresa_id');
        });

        // La clave foránea se conserva: MySQL, MariaDB y SQLite la actualizan solas al renombrar
        // la columna, y quitar el NOT NULL no cambia el tipo.
        Schema::table('contrato_docencia', function (Blueprint $table) {
            $table->renameColumn('personas_id', 'persona_id');
        });
        Schema::table('contrato_docencia', function (Blueprint $table) {
            $table->unsignedBigInteger('persona_id')->nullable()->comment('id de la persona contratada para la docencia')->change();
        });

        Schema::table('linea_oferta', function (Blueprint $table) {
            $table->boolean('por_consumo')->default(false)->after('vigente')->comment('Se factura según la cantidad real (por ejemplo, manuales por alumno)');
            $table->string('iva_motivo', 255)->nullable()->after('tipo_iva_id')->comment('Motivo del IVA exento, tipo cero o no sujeto (RD 1619/2012, art. 6)');
        });

        foreach (self::CON_AUTORIA as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropColumn(['persona_id_created', 'persona_id_updated']);
            });
        }

        // Tabla puente: no necesita fechas.
        Schema::table('itinerario_curso', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::table('itinerario_curso', function (Blueprint $table) {
            $table->timestamp('created_at', 0)->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at', 0)->nullable()->comment('Timestamp de actualización');
        });

        foreach (self::CON_AUTORIA as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
                $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');
            });
        }

        Schema::table('linea_oferta', function (Blueprint $table) {
            $table->dropColumn(['por_consumo', 'iva_motivo']);
        });

        // Si ya hay contratos sin persona, volver a NOT NULL falla: así no se pierden datos.
        Schema::table('contrato_docencia', function (Blueprint $table) {
            $table->unsignedBigInteger('persona_id')->nullable(false)->comment('id del empleado contratado para la docencia')->change();
        });
        Schema::table('contrato_docencia', function (Blueprint $table) {
            $table->renameColumn('persona_id', 'personas_id');
        });

        Schema::table('alumno', function (Blueprint $table) {
            $table->renameColumn('empresa_id', 'empresas_id');
        });

        Schema::table('oferta', function (Blueprint $table) {
            $table->renameColumn('usuario_id', 'usuarios_id');
            $table->renameColumn('propuesta_id', 'propuestas_id');
            $table->renameColumn('encargo_id', 'encargos_id');
        });
    }
};
