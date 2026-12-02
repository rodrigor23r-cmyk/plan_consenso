<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servicio', function (Blueprint $table) {
            $table->comment('Lista de servicios predefinidos');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->tinyInteger('unidad_servicio_id')->comment('id de la unidad del servicio');
            $table->string('nombre', 45)->comment('Nombre o descripción del servicio');
            $table->string('descripcion', 45)->comment('Tipo, ámbito o sección');
            $table->boolean('propio')->comment('El servicio es propio, verdadero o falso');
            $table->timestamp('created_at')->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at')->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->index('unidad_servicio_id', 'fk_servicio_unidad_servicio1_idx');
            $table->foreign('unidad_servicio_id', 'fk_servicio_unidad_servicio1')->references('id')->on('unidad_servicio')->onDelete('no action')->onUpdate('no action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicio');
    }
};