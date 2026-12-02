<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curso_catalogo', function (Blueprint $table) {
            $table->comment('Lista de cursos registrados');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->tinyInteger('familia_profesional_id')->comment('id de la familia profesional');
            $table->tinyInteger('nivel_curso_id')->comment('id de nivel de curso');
            $table->string('nombre', 45)->comment('Nombre del curso');
            $table->string('descripcion', 180)->comment('Descripción del curso');
            $table->integer('horas')->comment('Número de horas totales del curso');
            $table->timestamp('created_at')->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at')->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->index('familia_profesional_id', 'fk_curso_catalogo_familia_profesional1_idx');
            $table->index('nivel_curso_id', 'fk_curso_catalogo_nivel_curso1_idx');

            $table->foreign('familia_profesional_id', 'fk_curso_catalogo_familia_profesional1')->references('id')->on('familia_profesional')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('nivel_curso_id', 'fk_curso_catalogo_nivel_curso1')->references('id')->on('nivel_curso')->onDelete('NO ACTION')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curso_catalogo');
    }
};