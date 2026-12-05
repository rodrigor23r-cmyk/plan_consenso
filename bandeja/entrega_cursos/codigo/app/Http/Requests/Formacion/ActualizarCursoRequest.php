<?php

namespace App\Http\Requests\Formacion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos del formulario "Editar curso": que lleguen todos y con forma correcta.
 *
 * Aquí solo va lo que se comprueba mirando el formulario (obligatorio, longitud, que la familia exista...).
 * Las reglas de negocio, que dependen del estado de los datos al guardar, van en el servicio (ActualizarCurso).
 * Quién puede editar lo decide CursoCatalogoPolicy en la ruta, antes de llegar aquí.
 *
 * Si algo falla, Laravel vuelve al formulario con los errores ($errors) y lo escrito (old()).
 */
final class ActualizarCursoRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // Las longitudes son las de las columnas de curso_catalogo.
            'nombre' => ['required', 'string', 'max:90',
                // Que no haya otro curso con el mismo nombre. ignore(): el propio curso no cuenta.
                Rule::unique('curso_catalogo', 'nombre')->ignore($this->route('curso'))],
            'descripcion' => ['required', 'string', 'max:180'],
            'horas' => ['required', 'integer', 'min:1', 'max:2000'],
            'familia_profesional_id' => ['required', 'integer', Rule::exists('familia_profesional', 'id')],
            'nivel_curso_id' => ['required', 'integer', Rule::exists('nivel_curso', 'id')],
        ];
    }

    /** Nombres de los campos en los mensajes (:attribute). */
    public function attributes(): array
    {
        return [
            'nombre' => 'el nombre',
            'descripcion' => 'la descripción',
            'horas' => 'las horas',
            'familia_profesional_id' => 'la familia profesional',
            'nivel_curso_id' => 'el nivel',
        ];
    }

    /** El ERP no tiene traducciones de validación: los mensajes se escriben aquí, en castellano. */
    public function messages(): array
    {
        return [
            'required' => 'Falta :attribute.',
            'nombre.max' => 'El nombre admite como máximo :max caracteres.',
            'nombre.unique' => 'Ya existe un curso con ese nombre.',
            'descripcion.max' => 'La descripción admite como máximo :max caracteres.',
            'horas.integer' => 'Las horas deben ser un número entero.',
            'horas.min' => 'Un curso tiene al menos :min hora.',
            'horas.max' => 'Un curso tiene como máximo :max horas.',
            'familia_profesional_id.integer' => 'Elige una familia profesional de la lista.',
            'familia_profesional_id.exists' => 'Elige una familia profesional de la lista.',
            'nivel_curso_id.integer' => 'Elige un nivel de la lista.',
            'nivel_curso_id.exists' => 'Elige un nivel de la lista.',
        ];
    }
}
