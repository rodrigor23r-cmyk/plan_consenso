<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('familia_profesional', function (Blueprint $table) {
            $table->comment('Familias profesionales a las que pertenece un curso');

            $table->tinyInteger('id')->primary()->comment('Clave primaria');
            $table->string('codigo', 3)->comment('Código de la familia profesional');
            $table->string('nombre', 45)->comment('Nombre de la familia profesional');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('familia_profesional');
    }
};