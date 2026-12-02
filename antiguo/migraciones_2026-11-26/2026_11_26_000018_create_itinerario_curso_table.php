<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itinerario_curso', function (Blueprint $table) {
            $table->comment('Relación entre intinerarios formativos y cursos');

            $table->unsignedBigInteger('itinerario_catalogo_id')->comment('id del catálogo de itinerarios');
            $table->unsignedBigInteger('curso_catalogo_id')->comment('id del catálogo de cursos');
            $table->timestamp('created_at', 0)->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at', 0)->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->primary(['itinerario_catalogo_id', 'curso_catalogo_id']);
            $table->index('curso_catalogo_id', 'fk_itinerario_curso_curso_catalogo1_idx');
            $table->index('itinerario_catalogo_id', 'fk_itinerario_curso_itinerario_catalogo1_idx');

            $table->foreign('itinerario_catalogo_id', 'fk_itinerario_curso_itinerario_catalogo1')->references('id')->on('itinerario_catalogo')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('curso_catalogo_id', 'fk_itinerario_curso_curso_catalogo1')->references('id')->on('curso_catalogo')->onDelete('NO ACTION')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerario_curso');
    }
};
