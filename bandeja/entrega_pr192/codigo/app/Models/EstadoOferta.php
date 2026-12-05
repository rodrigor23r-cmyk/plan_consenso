<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoOferta extends Model
{
    public const BORRADOR = 1;

    public const ENVIADO = 2;

    public const ACEPTADO = 3;

    public const RECHAZADO = 4;

    public const SUSTITUIDO = 5;

    protected $table = 'estado_oferta';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'id' => 'int',
    ];

    protected $fillable = [
        'codigo',
    ];

    public function oferta()
    {
        return $this->hasMany(Oferta::class, 'estado_oferta_id');
    }
}
