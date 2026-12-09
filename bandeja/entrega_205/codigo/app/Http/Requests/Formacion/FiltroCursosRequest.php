<?php

namespace App\Http\Requests\Formacion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado de cursos (parámetros de la URL: ?q=excel&familia=12&activo=1).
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
            // 1 = solo activos, 0 = solo inactivos, vacío = todos.
            'activo' => ['nullable', Rule::in(['0', '1'])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'q.max' => 'La búsqueda admite como máximo :max caracteres.',
            'familia.*' => 'La familia profesional elegida no existe.',
            'activo.in' => 'Elige activos, inactivos o todos.',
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

    /**
     * true = solo activos, false = solo inactivos, null = todos.
     *
     * Comparación explícita con '1' y '0': filled() y boolean() tratan "0" de formas distintas
     * (filled('activo') con "0" es true, pero "0" es falsy en PHP). Así no hay dudas.
     */
    public function activo(): ?bool
    {
        return match ($this->query('activo')) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }
}
