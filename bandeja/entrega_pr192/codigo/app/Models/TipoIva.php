<?php

namespace App\Models;

use App\Enums\TratamientoIva;
use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de IVA de formación. Sus códigos y porcentajes son los del ERP (App\Enums\TratamientoIva).
 *
 * Ojo: comercial también lee esta tabla (App\Services\Comercial\FiscalidadPropuesta::opciones()).
 * No renombrar la tabla ni las columnas codigo y porcentaje_iva sin hablarlo con Javier.
 */
class TipoIva extends Model
{
    protected $table = 'tipo_iva';

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'id' => 'int',
        'porcentaje_iva' => 'int',
    ];

    protected $fillable = [
        'codigo',
        'porcentaje_iva',
    ];

    public function linea_oferta()
    {
        return $this->hasMany(LineaOferta::class);
    }

    /**
     * El tratamiento del ERP que corresponde a este tipo. Es lo que se enviará al ERP
     * (iva_codigo) al convertir la oferta en propuesta.
     */
    public function tratamiento(): TratamientoIva
    {
        return TratamientoIva::from($this->codigo);
    }
}
