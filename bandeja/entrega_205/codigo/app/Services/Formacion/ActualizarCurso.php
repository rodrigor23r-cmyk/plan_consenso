<?php

namespace App\Services\Formacion;

use App\Models\CursoCatalogo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Guarda los cambios de un curso del catálogo.
 *
 * Regla de negocio (de ejemplo, pendiente de confirmar con el cliente):
 * si el curso ya tiene ediciones, sus horas no se cambian. Cada edición se planificó y se
 * presupuestó con las horas del catálogo; si cambiaran, el catálogo ya no explicaría esas ediciones.
 * El resto de datos (código, nombre, descripción, familia, nivel, activo) se puede cambiar siempre.
 *
 * La regla va aquí y no en el FormRequest porque depende de los datos en el momento de guardar.
 * Por eso se lee el curso dentro de la transacción y bloqueado (lockForUpdate): si dos personas
 * guardan a la vez, la segunda espera y lee lo que guardó la primera.
 *
 * Código repetido a la vez por dos personas: igual que en CrearCurso, lo frena el índice único.
 */
final class ActualizarCurso
{
    /** @param  array{codigo: string, nombre: string, descripcion: string, horas: int|string, familia_profesional_id: int|string, nivel_curso_id: int|string, activo: bool|string}  $datos */
    public function actualizar(int $cursoId, array $datos): CursoCatalogo
    {
        try {
            return DB::transaction(function () use ($cursoId, $datos): CursoCatalogo {
                $curso = CursoCatalogo::query()->lockForUpdate()->findOrFail($cursoId);

                $this->comprobarHoras($curso, (int) $datos['horas']);

                $curso->update($datos);

                return $curso;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['codigo' => 'Ya existe un curso con ese código.']);
        }
    }

    private function comprobarHoras(CursoCatalogo $curso, int $horasNuevas): void
    {
        if ($horasNuevas === $curso->horas || ! $curso->curso_edicions()->exists()) {
            return;
        }

        // Lanzar la excepción deshace la transacción: no se guarda nada, tampoco el resto de campos.
        throw ValidationException::withMessages([
            'horas' => sprintf('Este curso ya tiene ediciones: sus horas no se pueden cambiar (siguen siendo %d).', $curso->horas),
        ]);
    }
}
