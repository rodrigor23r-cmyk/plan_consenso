<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NivelCurso extends Model
{
    protected $table = 'nivel_curso';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'id' => 'int',
    ];

    protected $fillable = [
        'codigo',
    ];

    public function curso_catalogos()
    {
        return $this->hasMany(CursoCatalogo::class);
    }

    public function itinerario_catalogos()
    {
        return $this->hasMany(ItinerarioCatalogo::class);
    }
}
