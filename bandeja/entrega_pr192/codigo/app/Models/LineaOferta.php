<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LineaOferta extends Model
{
    protected $table = 'linea_oferta';

    protected $casts = [
        'curso_edicion_id' => 'int',
        'servicio_id' => 'int',
        'oferta_id' => 'int',
        'tipo_iva_id' => 'int',
        'cantidad' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'vigente' => 'boolean',
        'por_consumo' => 'boolean',
    ];

    protected $fillable = [
        'curso_edicion_id',
        'servicio_id',
        'oferta_id',
        'tipo_iva_id',
        'iva_motivo',
        'cantidad',
        'detalle',
        'precio_unitario',
        'vigente',
        'por_consumo',
        'created_at',
        'updated_at',
    ];

    public function curso_edicion()
    {
        return $this->belongsTo(CursoEdicion::class);
    }

    public function oferta()
    {
        return $this->belongsTo(Oferta::class, 'oferta_id');
    }

    public function servicio()
    {
        return $this->belongsTo(Servicio::class);
    }

    public function tipo_iva()
    {
        return $this->belongsTo(TipoIva::class);
    }
}
