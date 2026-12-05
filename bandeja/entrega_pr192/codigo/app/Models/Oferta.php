<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Oferta extends Model
{
    protected $table = 'oferta';

    protected $casts = [
        'proveedor_id' => 'int',
        'cliente_id' => 'int',
        'usuario_id' => 'int',
        'propuesta_id' => 'int',
        'encargo_id' => 'int',
        'estado_oferta_id' => 'int',
        'numero' => 'int',
        'fecha_alta' => 'datetime',
        'anticipo_pago' => 'int',
        'version' => 'int',
    ];

    protected $fillable = [
        'proveedor_id',
        'cliente_id',
        'usuario_id',
        'propuesta_id',
        'encargo_id',
        'estado_oferta_id',
        'numero',
        'descripcion',
        'fecha_alta',
        'anticipo_pago',
        'version',
        'created_at',
        'updated_at',
    ];

    /** El cliente: la empresa a la que se ofrece el curso. */
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'cliente_id');
    }

    /** Quien imparte el curso. En el ERP, proveedor_id apunta siempre a empresas.id. */
    public function proveedor()
    {
        return $this->belongsTo(Empresa::class, 'proveedor_id');
    }

    public function encargo()
    {
        return $this->belongsTo(Encargo::class);
    }

    public function estado_oferta()
    {
        return $this->belongsTo(EstadoOferta::class);
    }

    public function propuesta()
    {
        return $this->belongsTo(Propuesta::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function linea_oferta()
    {
        return $this->hasMany(LineaOferta::class);
    }
}
