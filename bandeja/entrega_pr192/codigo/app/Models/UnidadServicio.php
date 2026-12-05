<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnidadServicio extends Model
{
    protected $table = 'unidad_servicio';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'id' => 'int',
    ];

    protected $fillable = [
        'codigo',
    ];

    public function servicios()
    {
        return $this->hasMany(Servicio::class);
    }
}
