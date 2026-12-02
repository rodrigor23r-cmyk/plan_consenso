<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matriculacion', function (Blueprint $table) {
            $table->comment('Matriculas de los alumnos en el centro');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->unsignedBigInteger('alumno_id')->comment('id del alumno matriculado');
            $table->unsignedBigInteger('curso_edicion_id')->comment('id de la edidión del curso en el que se matricula un alumno');
            $table->tinyInteger('estado_matricula_id')->comment('id del estado de matricula');
            $table->dateTime('fecha_matricula')->comment('Fecha de matriculación');
            $table->dateTime('fecha_pago')->comment('Fecha de pago');
            $table->timestamp('created_at', 0)->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at', 0)->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->index('alumno_id', 'fk_matriculacion_alumno1_idx');
            $table->index('estado_matricula_id', 'fk_matriculacion_estado_matricula1_idx');
            $table->index('curso_edicion_id', 'fk_matriculacion_curso_edicion1_idx');
            $table->unique(['id', 'alumno_id'], 'uq_alumno_curso')->comment('Un alumno sólo puede matricularse una vez en el mismo curso');

            $table->foreign('alumno_id', 'fk_matriculacion_alumno1')->references('id')->on('alumno')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('estado_matricula_id', 'fk_matriculacion_estado_matricula1')->references('id')->on('estado_matricula')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('curso_edicion_id', 'fk_matriculacion_curso_edicion1')->references('id')->on('curso_edicion')->onDelete('NO ACTION')->onUpdate('NO ACTION');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriculacion');
    }
};

