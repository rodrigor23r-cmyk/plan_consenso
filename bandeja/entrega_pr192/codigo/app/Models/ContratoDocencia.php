<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContratoDocencia extends Model
{
    protected $table = 'contrato_docencia';

    protected $casts = [
        'persona_id' => 'int',
        'curso_edicion_id' => 'int',
        'coste_unitario' => 'decimal:2',
        'cantidad' => 'int',
    ];

    protected $fillable = [
        'persona_id',
        'curso_edicion_id',
        'coste_unitario',
        'cantidad',
        'especialidad',
        'created_at',
        'updated_at',
    ];

    public function curso_edicion()
    {
        return $this->belongsTo(CursoEdicion::class);
    }

    public function persona()
    {
        return $this->belongsTo(Persona::class);
    }
}
