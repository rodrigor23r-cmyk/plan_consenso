<?php

namespace App\Services\Formacion;

use App\Models\CursoCatalogo;
use App\Models\FamiliaProfesional;
use App\Models\NivelCurso;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Consultas de solo lectura de las pantallas del catálogo de cursos. No modifica nada. */
final class ConsultaCursos
{
    public const POR_PAGINA = 20;

    /**
     * Listado paginado, por nombre, con su familia, su nivel y cuántas ediciones tiene.
     *
     * with(): carga las familias y niveles de toda la página en 2 consultas, no en 2 por fila
     * (el problema "N+1"). withCount(): cuenta las ediciones dentro de la misma consulta.
     *
     * $activo: true = solo activos, false = solo inactivos, null = todos.
     */
    public function listado(?string $busqueda = null, ?int $familiaId = null, ?bool $activo = null): LengthAwarePaginator
    {
        return CursoCatalogo::query()
            ->with(['familia_profesional:id,codigo,nombre', 'nivel_curso:id,codigo'])
            ->withCount('curso_edicions')
            ->when($busqueda !== null, function (Builder $consulta) use ($busqueda): void {
                $patron = '%'.$busqueda.'%';
                // Entre paréntesis: (nombre OR descripción OR código) AND familia AND activo.
                $consulta->where(fn (Builder $q) => $q->where('nombre', 'like', $patron)
                    ->orWhere('descripcion', 'like', $patron)
                    ->orWhere('codigo', 'like', $patron));
            })
            ->when($familiaId !== null, fn (Builder $consulta) => $consulta->where('familia_profesional_id', $familiaId))
            ->when($activo !== null, fn (Builder $consulta) => $consulta->where('activo', $activo))
            // El id desempata: sin él, dos cursos con el mismo orden podrían salir en las dos páginas.
            ->orderBy('nombre')->orderBy('id')
            ->paginate(self::POR_PAGINA);
    }

    /** Familias profesionales para los desplegables, por nombre. */
    public function familias(): Collection
    {
        return FamiliaProfesional::query()->orderBy('nombre')->get(['id', 'codigo', 'nombre']);
    }

    /** Niveles para el desplegable, en su orden (1, 2, 3 y "-"). */
    public function niveles(): Collection
    {
        return NivelCurso::query()->orderBy('id')->get(['id', 'codigo']);
    }

    /** Ediciones del curso: la pantalla avisa de que entonces sus horas no se pueden cambiar. */
    public function numeroEdiciones(CursoCatalogo $curso): int
    {
        return $curso->curso_edicions()->count();
    }
}
