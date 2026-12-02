<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumno', function (Blueprint $table) {
            $table->comment('Listado de alumnos');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->unsignedBigInteger('empresas_id')->nullable()->comment('id de la empresa a la que pertenece el alumno, puede no pertenecer a ninguna');
            $table->string('nombre', 45)->comment('Nombre del alumno');
            $table->string('apellidos', 90)->comment('Apellidos del alumno');
            $table->string('direccion', 120)->comment('Dirección del alumno');
            $table->string('nif', 12)->comment('NIF del alumno');
            $table->string('email', 45)->comment('Correo electrónico del alumno');
            $table->timestamp('created_at', 0)->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at', 0)->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->index('empresas_id', 'fk_alumno_empresas1_idx');
            $table->unique('nif', 'uq_nif');

            $table->foreign('empresas_id', 'fk_alumno_empresas1')->references('id')->on('empresas')->onDelete('NO ACTION')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumno');
    }
};