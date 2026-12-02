<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('linea_oferta', function (Blueprint $table) {
            $table->comment('Las líneas de una oferta o desglose');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->unsignedBigInteger('curso_edicion_id')->comment('id de la edición del curso al que hace referencia');
            $table->unsignedBigInteger('servicio_id')->comment('id del servicio');
            $table->unsignedBigInteger('oferta_id')->comment('id de la oferta a la que pertenece');
            $table->tinyInteger('tipo_iva_id')->comment('id del tipo de iva');
            $table->integer('cantidad')->comment('Cantidad de producto o servicio');
            $table->string('detalle', 240)->comment('Detalle o referencia de la línea de una oferta');
            $table->decimal('precio_unitario', 10, 2)->comment('Precio por unidad');
            $table->tinyInteger('vigente')->comment('La línea de oferta está en vigor, es verdadero');
            $table->timestamp('created_at', 0)->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at', 0)->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->index('servicio_id', 'fk_linea_oferta_servicio1_idx');
            $table->index('oferta_id', 'fk_linea_oferta_oferta1_idx');
            $table->index('tipo_iva_id', 'fk_linea_oferta_tipo_iva1_idx');
            $table->index('curso_edicion_id', 'fk_linea_oferta_curso_edicion1_idx');

            $table->foreign('servicio_id', 'fk_linea_oferta_servicio1')->references('id')->on('servicio')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('oferta_id', 'fk_linea_oferta_oferta1')->references('id')->on('oferta')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('tipo_iva_id', 'fk_linea_oferta_tipo_iva1')->references('id')->on('tipo_iva')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('curso_edicion_id', 'fk_linea_oferta_curso_edicion1')->references('id')->on('curso_edicion')->onDelete('NO ACTION')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linea_oferta');
    }
};