<?php

namespace Tests\Feature;

use App\Enums\TratamientoIva;
use App\Models\TipoIva;
use App\Services\Comercial\FiscalidadPropuesta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Contrato entre el catálogo de IVA de formación (tabla tipo_iva) y el del ERP (TratamientoIva).
 *
 * La lista de tipos vive en dos sitios. Si alguien cambia uno sin el otro, este test se pone en rojo
 * antes de que una oferta mande al ERP un IVA que el ERP no acepta.
 */
class FormacionIvaContratoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_tipo_de_formacion_es_un_tratamiento_del_erp_con_el_mismo_porcentaje(): void
    {
        foreach (TipoIva::all() as $tipo) {
            $tratamiento = TratamientoIva::tryFrom($tipo->codigo);

            $this->assertNotNull($tratamiento, "El código {$tipo->codigo} no existe en el ERP.");
            $this->assertSame($tratamiento->porcentaje(), $tipo->porcentaje_iva, "Porcentaje distinto en {$tipo->codigo}.");
            $this->assertSame($tratamiento, $tipo->tratamiento());
        }
    }

    public function test_formacion_ofrece_todos_los_tratamientos_del_erp(): void
    {
        // legacy_0 solo existe para presupuestos antiguos del ERP: formación no lo usa.
        $esperados = collect(TratamientoIva::cases())
            ->reject(fn (TratamientoIva $tratamiento) => $tratamiento === TratamientoIva::Legacy0)
            ->map(fn (TratamientoIva $tratamiento) => $tratamiento->value)
            ->sort()->values()->all();

        $this->assertSame($esperados, TipoIva::orderBy('codigo')->pluck('codigo')->all());
    }

    public function test_comercial_sigue_ofreciendo_todos_sus_tratamientos_con_el_catalogo_de_formacion(): void
    {
        // FiscalidadPropuesta (Javier) lee tipo_iva: un porcentaje distinto ocultaría ese tratamiento en las propuestas.
        $this->assertSame(array_keys(FiscalidadPropuesta::TIPOS), array_keys(FiscalidadPropuesta::opciones()));
    }

    public function test_los_tratamientos_sin_cuota_piden_motivo(): void
    {
        // En la pantalla de oferta, estas líneas tendrán que llevar iva_motivo (el ERP lo exige).
        $conMotivo = TipoIva::all()
            ->filter(fn (TipoIva $tipo) => $tipo->tratamiento()->requiereMotivo())
            ->pluck('codigo')->sort()->values()->all();

        $this->assertSame(['exento', 'no_sujeto', 'tipo_cero'], $conMotivo);
    }
}
