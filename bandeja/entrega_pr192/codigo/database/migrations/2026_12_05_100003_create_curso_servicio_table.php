<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plantilla de servicios de cada curso del catálogo (issue #131).
 * Al elegir el curso en una oferta, cada fila se copia a una línea de la oferta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curso_servicio', function (Blueprint $table) {
            $table->comment('Servicios que lleva normalmente cada curso del catálogo');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->unsignedBigInteger('curso_catalogo_id')->comment('id del curso');
            $table->unsignedBigInteger('servicio_id')->comment('id del servicio');
            $table->boolean('obligatorio')->default(true)->comment('Si es falso, el comercial puede quitar la línea');
            $table->decimal('cantidad_defecto', 10, 2)->nullable()->comment('Solo para la unidad ud; nulo en las demás unidades');
            $table->boolean('por_consumo')->default(false)->comment('Si es verdadero, la línea se factura según lo que se consuma de verdad');
            $table->unsignedSmallInteger('orden')->default(0)->comment('Orden de las líneas');
            $table->timestamp('created_at', 0)->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at', 0)->nullable()->comment('Timestamp de actualización');

            // El UNIQUE empieza por curso_catalogo_id, así que también sirve de índice para su clave foránea.
            $table->unique(['curso_catalogo_id', 'servicio_id'], 'uq_curso_servicio_curso_servicio');
            $table->index('servicio_id', 'fk_curso_servicio_servicio1_idx');

            $table->foreign('curso_catalogo_id', 'fk_curso_servicio_curso_catalogo1')->references('id')->on('curso_catalogo')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('servicio_id', 'fk_curso_servicio_servicio1')->references('id')->on('servicio')->onDelete('NO ACTION')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curso_servicio');
    }
};
