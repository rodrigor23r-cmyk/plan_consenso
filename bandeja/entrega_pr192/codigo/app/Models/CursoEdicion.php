<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CursoEdicion extends Model
{
    protected $table = 'curso_edicion';

    protected $casts = [
        'curso_catalogo_id' => 'int',
        'estado_curso_id' => 'int',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'dias' => 'int',
        'horas' => 'int',
        'alumnos' => 'int',
    ];

    protected $fillable = [
        'curso_catalogo_id',
        'estado_curso_id',
        'nombre',
        'descripcion',
        'fecha_inicio',
        'fecha_fin',
        'dias',
        'lugar',
        'horas',
        'alumnos',
        'created_at',
        'updated_at',
    ];

    public function curso_catalogo()
    {
        return $this->belongsTo(CursoCatalogo::class);
    }

    public function estado_curso()
    {
        return $this->belongsTo(EstadoCurso::class);
    }

    public function contrato_docencia()
    {
        return $this->hasMany(ContratoDocencia::class);
    }

    public function linea_oferta()
    {
        return $this->hasMany(LineaOferta::class);
    }

    public function materials()
    {
        return $this->hasMany(Material::class);
    }

    public function matriculacions()
    {
        return $this->hasMany(Matriculacion::class);
    }
}
