<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curso_edicion', function (Blueprint $table) {
            $table->comment('Lista de cursos planificados para impartirse');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->unsignedBigInteger('curso_catalogo_id')->comment('id del curso en el catálogo');
            $table->tinyInteger('estado_curso_id')->comment('id del estado del curso');
            $table->string('nombre', 90)->comment('Nombre de la edición del curso');
            $table->string('descripcion', 240)->comment('Descripción de la edición del curso');
            $table->date('fecha_inicio')->comment('Fecha de inicio del curso');
            $table->date('fecha_fin')->comment('Fecha de finalización del curso');
            $table->integer('dias')->comment('Días lectivos del curso');
            $table->string('lugar', 45)->comment('Lugar de impartición del curso');
            $table->integer('horas')->comment('Horas totales del curso');
            $table->integer('alumnos')->comment('Máximo de alumnos admitidos');
            $table->timestamp('created_at', 0)->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at', 0)->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->index('curso_catalogo_id', 'fk_curso_edicion_curso_catalogo1_idx');
            $table->index('estado_curso_id', 'fk_curso_edicion_estado_curso1_idx');

            $table->foreign('curso_catalogo_id', 'fk_curso_edicion_curso_catalogo1')->references('id')->on('curso_catalogo')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('estado_curso_id', 'fk_curso_edicion_estado_curso1')->references('id')->on('estado_curso')->onDelete('NO ACTION')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curso_edicion');
    }
};