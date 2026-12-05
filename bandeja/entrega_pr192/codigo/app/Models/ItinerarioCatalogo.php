<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItinerarioCatalogo extends Model
{
    protected $table = 'itinerario_catalogo';

    protected $casts = [
        'familia_profesional_id' => 'int',
        'nivel_curso_id' => 'int',
    ];

    protected $fillable = [
        'familia_profesional_id',
        'nivel_curso_id',
        'codigo',
        'nombre',
        'descripcion',
        'created_at',
        'updated_at',
    ];

    public function familia_profesional()
    {
        return $this->belongsTo(FamiliaProfesional::class);
    }

    public function nivel_curso()
    {
        return $this->belongsTo(NivelCurso::class);
    }

    /** Cursos del itinerario (tabla puente itinerario_curso). */
    public function curso_catalogos()
    {
        return $this->belongsToMany(CursoCatalogo::class, 'itinerario_curso', 'itinerario_catalogo_id', 'curso_catalogo_id');
    }
}
