<?php

namespace App\Http\Requests\Formacion;

use App\Models\CursoCatalogo;

/**
 * Datos del formulario "Editar curso". Mismos campos y mensajes que el alta (GuardarCursoRequest).
 *
 * Solo cambia una cosa: el curso que se edita no cuenta como repetido. Si no, guardar "Excel avanzado"
 * con su propio nombre daría "Ya existe un curso con ese nombre".
 *
 * Desactivar o volver a activar un curso es editarlo: la casilla "activo" va en este formulario.
 * Si algo falla, Laravel vuelve al formulario con los errores ($errors) y lo escrito (old()).
 */
final class ActualizarCursoRequest extends GuardarCursoRequest
{
    /** El {curso} de la ruta, que Laravel ya ha convertido en un CursoCatalogo. */
    protected function cursoQueSeEdita(): ?CursoCatalogo
    {
        return $this->route('curso');
    }
}
