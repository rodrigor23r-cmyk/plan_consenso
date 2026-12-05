<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CursoCatalogo extends Model
{
    protected $table = 'curso_catalogo';

    protected $casts = [
        'familia_profesional_id' => 'int',
        'nivel_curso_id' => 'int',
        'horas' => 'int',
    ];

    protected $fillable = [
        'familia_profesional_id',
        'nivel_curso_id',
        'nombre',
        'descripcion',
        'horas',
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

    public function curso_edicions()
    {
        return $this->hasMany(CursoEdicion::class);
    }

    /** Itinerarios que incluyen este curso (tabla puente itinerario_curso). */
    public function itinerario_catalogos()
    {
        return $this->belongsToMany(ItinerarioCatalogo::class, 'itinerario_curso', 'curso_catalogo_id', 'itinerario_catalogo_id');
    }

    public function curso_servicios()
    {
        return $this->hasMany(CursoServicio::class)->orderBy('orden');
    }
}
