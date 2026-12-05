<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoMatricula extends Model
{
    public const EN_CURSO = 1;

    public const ACEPTADA = 2;

    public const CANCELADA = 3;

    protected $table = 'estado_matricula';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'id' => 'int',
    ];

    protected $fillable = [
        'codigo',
    ];

    public function matriculacions()
    {
        return $this->hasMany(Matriculacion::class);
    }
}
