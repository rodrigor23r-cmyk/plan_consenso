<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CursoCatalogo extends Model
{
    protected $table = 'curso_catalogo';

    protected $casts = [
        'familia_profesional_id' => 'int',
        'nivel_curso_id' => 'int',
        'horas' => 'int',
        'activo' => 'bool',
    ];

    protected $fillable = [
        'codigo',
        'familia_profesional_id',
        'nivel_curso_id',
        'nombre',
        'descripcion',
        'horas',
        'activo',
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

    /**
     * Regla de #205: un curso inactivo no admite ediciones nuevas.
     * La comprobará el servicio que cree ediciones (todavía no existe) antes de guardar.
     */
    public function admiteEdicionesNuevas(): bool
    {
        return $this->activo;
    }

    /** CursoCatalogo::query()->activos(): solo los cursos activos (para elegir curso en una edición nueva). */
    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true);
    }
}
