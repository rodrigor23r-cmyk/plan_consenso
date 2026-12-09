<?php

namespace App\Services\Formacion;

use App\Models\CursoCatalogo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Da de alta un curso en el catálogo.
 *
 * El FormRequest ya ha comprobado que el código no se repite. Pero entre esa comprobación y el
 * INSERT pasan unos milisegundos: si dos administradores dan de alta el mismo código a la vez, los
 * dos pasan la validación. El índice único de la base de datos frena al segundo; aquí se traduce
 * ese error a un mensaje para el formulario, en vez de una página de error 500.
 */
final class CrearCurso
{
    /** @param  array{codigo: string, nombre: string, descripcion: string, horas: int|string, familia_profesional_id: int|string, nivel_curso_id: int|string, activo: bool|string}  $datos */
    public function crear(array $datos): CursoCatalogo
    {
        try {
            return DB::transaction(fn (): CursoCatalogo => CursoCatalogo::query()->create($datos));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['codigo' => 'Ya existe un curso con ese código.']);
        }
    }
}
