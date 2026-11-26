<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nivel_curso', function (Blueprint $table) {
            $table->comment('Nivel de curso básico, medio o superior');

            $table->tinyInteger('id')->primary()->comment('Clave primaria');
            $table->string('nombre', 45)->comment('Nombre del nivel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nivel_curso');
    }
};