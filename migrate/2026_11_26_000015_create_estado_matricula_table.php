<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estado_matricula', function (Blueprint $table) {
            $table->comment('Lista de tipos de estado predefinidos en la matriculación');

            $table->tinyInteger('id')->primary()->comment('Clave primaria');
            $table->string('nombre', 45)->comment('Nombre del tipo de estado para la matrícula');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estado_matricula');
    }
};