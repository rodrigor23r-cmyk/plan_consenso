<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oferta', function (Blueprint $table) {
            $table->comment('Ofertas iniciales creadas por el usuario');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->unsignedBigInteger('proveedor_id')->comment('id del proveedor');
            $table->unsignedBigInteger('cliente_id')->comment('id del cliente');
            $table->unsignedBigInteger('usuarios_id')->comment('id del usuario que crea la oferta');
            $table->unsignedBigInteger('propuestas_id')->nullable()->comment('id de la propuesta para obtener el prefijo de referencia a una oferta generada');
            $table->unsignedBigInteger('encargos_id')->nullable()->comment('id del encargo para obtener el prefijo de referencia a una oferta generada');
            $table->tinyInteger('estado_oferta_id')->comment('id del estado de la oferta');
            $table->integer('numero')->comment('Número o serie de la factura');
            $table->string('descripcion', 240)->comment('Descripción de la operación');
            $table->dateTime('fecha_alta')->comment('Fecha y hora de alta de la oferta');
            $table->tinyInteger('anticipo_pago')->comment('Porcentaje de pago anticipado');
            $table->integer('version')->comment('Número de versión');
            $table->timestamp('created_at')->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at')->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->index('estado_oferta_id', 'fk_oferta_estado_oferta1_idx');
            $table->index('usuarios_id', 'fk_oferta_usuarios1_idx');
            $table->index('encargos_id', 'fk_oferta_encargos1_idx');
            $table->index('proveedor_id', 'fk_oferta_empresas1_idx');
            $table->index('cliente_id', 'fk_oferta_empresas2_idx');
            $table->index('propuestas_id', 'fk_oferta_propuestas1_idx');
            $table->unique('numero', 'uq_numero');

            $table->foreign('estado_oferta_id', 'fk_oferta_estado_oferta1')->references('id')->on('estado_oferta')->onDelete('no action')->onUpdate('no action');
            $table->foreign('usuarios_id', 'fk_oferta_usuarios1')->references('id')->on('usuarios')->onDelete('no action')->onUpdate('no action');
            $table->foreign('encargos_id', 'fk_oferta_encargos1')->references('id')->on('encargos')->onDelete('no action')->onUpdate('no action');
            $table->foreign('proveedor_id', 'fk_oferta_empresas1')->references('id')->on('empresas')->onDelete('no action')->onUpdate('no action');
            $table->foreign('cliente_id', 'fk_oferta_empresas2')->references('id')->on('empresas')->onDelete('no action')->onUpdate('no action');
            $table->foreign('propuestas_id', 'fk_oferta_propuestas1')->references('id')->on('propuestas')->onDelete('no action')->onUpdate('no action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oferta');
    }
};