<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contrato_docencia', function (Blueprint $table) {
            $table->comment('Encargos de docencia que pueden realizar empresas o personal externo en cada actividad');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->unsignedBigInteger('personas_id')->comment('id del empleado contratado para la docencia');
            $table->unsignedBigInteger('curso_edicion_id')->comment('id de la edición del curso en la que se contrata un docente');
            $table->decimal('coste_unitario', 10, 2)->comment('Coste por unidad aplicado por la subcontrata');
            $table->integer('cantidad')->comment('Unidades incluidas');
            $table->string('especialidad', 180)->comment('Especialidad en la que el empleado es contratado');
            $table->timestamp('created_at', 0)->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at', 0)->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->index('personas_id', 'fk_contrato_docencia_personas1_idx');
            $table->index('curso_edicion_id', 'fk_contrato_docencia_curso_edicion1_idx');

            $table->foreign('personas_id', 'fk_contrato_docencia_personas1')->references('id')->on('personas')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('curso_edicion_id', 'fk_contrato_docencia_curso_edicion1')->references('id')->on('curso_edicion')->onDelete('NO ACTION')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contrato_docencia');
    }
};
