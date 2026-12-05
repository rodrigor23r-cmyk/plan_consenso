<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    protected $table = 'servicio';

    protected $casts = [
        'unidad_servicio_id' => 'int',
        'propio' => 'bool',
    ];

    protected $fillable = [
        'unidad_servicio_id',
        'nombre',
        'descripcion',
        'propio',
        'created_at',
        'updated_at',
    ];

    public function unidad_servicio()
    {
        return $this->belongsTo(UnidadServicio::class);
    }

    public function linea_oferta()
    {
        return $this->hasMany(LineaOferta::class);
    }
}
