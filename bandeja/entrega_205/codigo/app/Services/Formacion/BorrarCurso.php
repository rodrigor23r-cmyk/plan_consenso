<?php

namespace App\Services\Formacion;

use App\Models\CursoCatalogo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Borra un curso del catálogo, solo si no se ha usado.
 *
 * "Usado" (issue #205) = tiene ediciones o forma parte de algún itinerario. Un curso usado no se
 * borra: esas ediciones e itinerarios dejarían de saber de qué curso son. Para que no se use más,
 * se desactiva.
 *
 * Su plantilla de servicios (curso_servicio: docencia, manual, coffee break...) es parte del propio
 * curso, no un uso: se borra con él. La clave foránea de curso_servicio es NO ACTION (no borra en
 * cascada), por eso se borran antes las filas hijas y después el curso, en la misma transacción.
 *
 * Es regla de negocio y depende de los datos en el momento de borrar: por eso va aquí y no en la
 * Policy, y se lee el curso bloqueado (lockForUpdate) dentro de la transacción.
 */
final class BorrarCurso
{
    /** @return string El nombre del curso borrado, para el mensaje de la pantalla. */
    public function borrar(int $cursoId): string
    {
        return DB::transaction(function () use ($cursoId): string {
            $curso = CursoCatalogo::query()->lockForUpdate()->findOrFail($cursoId);

            $this->comprobarQueNoSeHaUsado($curso);

            $curso->curso_servicios()->delete();
            $curso->delete();

            return $curso->nombre;
        });
    }

    private function comprobarQueNoSeHaUsado(CursoCatalogo $curso): void
    {
        $ediciones = $curso->curso_edicions()->count();
        $itinerarios = $curso->itinerario_catalogos()->count();

        if ($ediciones === 0 && $itinerarios === 0) {
            return;
        }

        $motivos = [];
        if ($ediciones > 0) {
            $motivos[] = $ediciones === 1 ? 'tiene 1 edición' : "tiene {$ediciones} ediciones";
        }
        if ($itinerarios > 0) {
            $motivos[] = $itinerarios === 1 ? 'forma parte de 1 itinerario' : "forma parte de {$itinerarios} itinerarios";
        }

        // Lanzar la excepción deshace la transacción: no se borra nada.
        throw ValidationException::withMessages([
            'curso' => sprintf('No se puede borrar «%s»: %s. Si no quieres que se use más, desactívalo.',
                $curso->nombre, implode(' y ', $motivos)),
        ]);
    }
}
