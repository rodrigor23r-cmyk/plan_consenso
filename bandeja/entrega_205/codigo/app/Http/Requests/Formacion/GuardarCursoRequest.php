<?php

namespace App\Http\Requests\Formacion;

use App\Models\CursoCatalogo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos del formulario "Nuevo curso": que lleguen todos y con forma correcta.
 *
 * "Editar curso" (ActualizarCursoRequest) hereda de esta clase: los campos y los mensajes son los mismos.
 * La única diferencia es cursoQueSeEdita(): al editar, el propio curso no cuenta como repetido.
 *
 * Aquí solo va lo que se comprueba mirando el formulario (obligatorio, longitud, que la familia exista...).
 * Las reglas que dependen del estado de los datos al guardar van en los servicios.
 * Quién puede crear o editar lo decide CursoCatalogoPolicy en la ruta, antes de llegar aquí.
 */
class GuardarCursoRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // Las longitudes son las de las columnas de curso_catalogo.
            'codigo' => ['required', 'string', 'max:20',
                // ignore(null) no ignora nada: en el alta se comparan todos los cursos.
                Rule::unique('curso_catalogo', 'codigo')->ignore($this->cursoQueSeEdita())],
            'nombre' => ['required', 'string', 'max:90',
                Rule::unique('curso_catalogo', 'nombre')->ignore($this->cursoQueSeEdita())],
            'descripcion' => ['required', 'string', 'max:180'],
            'horas' => ['required', 'integer', 'min:1', 'max:2000'],
            'familia_profesional_id' => ['required', 'integer', Rule::exists('familia_profesional', 'id')],
            'nivel_curso_id' => ['required', 'integer', Rule::exists('nivel_curso', 'id')],
            // required y no solo boolean: una casilla sin marcar no se envía. El formulario manda
            // siempre un campo oculto con 0 delante de la casilla (ver _campos.blade.php). Sin
            // required, si faltara, el curso se quedaría como estaba sin que nadie se enterase.
            'activo' => ['required', 'boolean'],
        ];
    }

    /** El curso que se está editando; en el alta, ninguno. */
    protected function cursoQueSeEdita(): ?CursoCatalogo
    {
        return null;
    }

    /** Nombres de los campos en los mensajes (:attribute). */
    public function attributes(): array
    {
        return [
            'codigo' => 'el código',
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
            'codigo.max' => 'El código admite como máximo :max caracteres.',
            'codigo.unique' => 'Ya existe un curso con ese código.',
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
            'activo.required' => 'Indica si el curso está activo.',
            'activo.boolean' => 'Indica si el curso está activo.',
        ];
    }
}
