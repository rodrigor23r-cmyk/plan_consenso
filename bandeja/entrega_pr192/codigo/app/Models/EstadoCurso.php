<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoCurso extends Model
{
    public const ALTA = 1;

    public const BAJA = 2;

    protected $table = 'estado_curso';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'id' => 'int',
    ];

    protected $fillable = [
        'codigo',
    ];

    public function curso_edicions()
    {
        return $this->hasMany(CursoEdicion::class);
    }
}
