<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Matriculacion extends Model
{
    protected $table = 'matriculacion';

    protected $casts = [
        'alumno_id' => 'int',
        'curso_edicion_id' => 'int',
        'estado_matricula_id' => 'int',
        'fecha_matricula' => 'datetime',
        'fecha_pago' => 'datetime',
    ];

    protected $fillable = [
        'alumno_id',
        'curso_edicion_id',
        'estado_matricula_id',
        'fecha_matricula',
        'fecha_pago',
        'created_at',
        'updated_at',
    ];

    public function alumno()
    {
        return $this->belongsTo(Alumno::class);
    }

    public function curso_edicion()
    {
        return $this->belongsTo(CursoEdicion::class);
    }

    public function estado_matricula()
    {
        return $this->belongsTo(EstadoMatricula::class);
    }
}
