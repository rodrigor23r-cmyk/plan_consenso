<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidad_servicio', function (Blueprint $table) {
            $table->comment('Unidad de cálculo vinculado a un servicio');

            $table->tinyInteger('id')->primary()->comment('Clave primaria');
            $table->string('nombre', 45)->unique('uq_nombre')->comment('Nombre de la unidad');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unidad_servicio');
    }
};