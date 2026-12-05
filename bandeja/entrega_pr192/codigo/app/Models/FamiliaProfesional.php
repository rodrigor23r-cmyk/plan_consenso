<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FamiliaProfesional extends Model
{
    protected $table = 'familia_profesional';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'id' => 'int',
    ];

    protected $fillable = [
        'codigo',
        'nombre',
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
