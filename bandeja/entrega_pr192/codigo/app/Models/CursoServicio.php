<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CursoServicio extends Model
{
    protected $table = 'curso_servicio';

    protected $casts = [
        'obligatorio' => 'bool',
        'cantidad_defecto' => 'decimal:2',
        'por_consumo' => 'bool',
    ];

    protected $fillable = [
        'curso_catalogo_id',
        'servicio_id',
        'obligatorio',
        'cantidad_defecto',
        'por_consumo',
        'orden',
        'created_at',
        'updated_at',
    ];

    public function servicio()
    {
        return $this->belongsTo(Servicio::class);
    }
}
