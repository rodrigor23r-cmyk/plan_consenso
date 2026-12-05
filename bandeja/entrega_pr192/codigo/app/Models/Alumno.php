<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alumno extends Model
{
    protected $table = 'alumno';

    protected $casts = [
        'empresa_id' => 'int',
    ];

    protected $fillable = [
        'empresa_id',
        'nombre',
        'apellidos',
        'direccion',
        'nif',
        'email',
        'created_at',
        'updated_at',
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function matriculacions()
    {
        return $this->hasMany(Matriculacion::class);
    }
}
