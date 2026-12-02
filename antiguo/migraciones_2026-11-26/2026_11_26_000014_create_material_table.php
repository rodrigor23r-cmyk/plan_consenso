<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material', function (Blueprint $table) {
            $table->comment('Materiales asignados a cada curso');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->unsignedBigInteger('curso_edicion_id')->comment('id de la edición del curso');
            $table->string('descripcion', 240)->comment('Descripción del material');
            $table->integer('cantidad')->comment('Número de unidades');
            $table->decimal('coste', 10, 2)->comment('Coste por unidad');
            $table->dateTime('fecha_entrega')->comment('Fecha de entrega del material a los alumnos');
            $table->timestamp('created_at', 0)->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at', 0)->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->index('curso_edicion_id', 'fk_material_curso_edicion1_idx');

            $table->foreign('curso_edicion_id', 'fk_material_curso_edicion1')->references('id')->on('curso_edicion')->onDelete('NO ACTION')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material');
    }
};
