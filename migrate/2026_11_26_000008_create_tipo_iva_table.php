<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipo_iva', function (Blueprint $table) {
            $table->comment('Tipos impositivos del IVA');

            $table->tinyInteger('id')->primary()->comment('Clave primaria');
            $table->string('nombre', 45)->unique('uq_nombre')->comment('Tipo de IVA');
            $table->tinyInteger('porcentaje_iva')->comment('Porcentaje de iva aplicado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipo_iva');
    }
};