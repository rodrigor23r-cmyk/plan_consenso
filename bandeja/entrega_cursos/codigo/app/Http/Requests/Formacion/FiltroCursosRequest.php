<?php

namespace App\Http\Requests\Formacion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado de cursos (parámetros de la URL: ?q=excel&familia=12).
 * Quién puede ver el listado lo decide CursoCatalogoPolicy en la ruta, antes de llegar aquí.
 */
final class FiltroCursosRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'familia' => ['nullable', 'integer', Rule::exists('familia_profesional', 'id')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'q.max' => 'La búsqueda admite como máximo :max caracteres.',
            'familia.*' => 'La familia profesional elegida no existe.',
        ];
    }

    /** Texto buscado, sin espacios en los extremos; null si no hay. */
    public function busqueda(): ?string
    {
        $texto = $this->string('q')->trim()->toString();

        // Comparación explícita: con `?: null`, buscar "0" (falsy en PHP) se perdería.
        return $texto === '' ? null : $texto;
    }

    /** Id de la familia elegida; null si no se ha elegido ninguna. */
    public function familia(): ?int
    {
        return $this->filled('familia') ? $this->integer('familia') : null;
    }
}
