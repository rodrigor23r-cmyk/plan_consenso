<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $table = 'material';

    protected $casts = [
        'curso_edicion_id' => 'int',
        'cantidad' => 'int',
        'coste' => 'decimal:2',
        'fecha_entrega' => 'datetime',
    ];

    protected $fillable = [
        'curso_edicion_id',
        'descripcion',
        'cantidad',
        'coste',
        'fecha_entrega',
        'created_at',
        'updated_at',
    ];

    public function curso_edicion()
    {
        return $this->belongsTo(CursoEdicion::class);
    }
}
