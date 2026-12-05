<?php

namespace App\Http\Controllers\Formacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Formacion\ActualizarCursoRequest;
use App\Http\Requests\Formacion\FiltroCursosRequest;
use App\Models\CursoCatalogo;
use App\Services\Formacion\ActualizarCurso;
use App\Services\Formacion\ConsultaCursos;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas del catálogo de cursos: listado y edición.
 *
 * El controlador solo coordina: recibe la petición ya autorizada (Policy en la ruta) y validada
 * (FormRequest), llama a un servicio y devuelve una vista o una redirección. No tiene consultas
 * ni reglas de negocio.
 *
 * - Si el servicio rechaza un cambio (ValidationException), Laravel vuelve solo al formulario
 *   con el mensaje en $errors. Por eso no hay try/catch.
 * - ConsultaCursos se usa en varias acciones: va en el constructor. ActualizarCurso solo en una:
 *   se inyecta en ese método.
 */
final class CursoCatalogoController extends Controller
{
    public function __construct(private readonly ConsultaCursos $consulta) {}

    public function index(FiltroCursosRequest $request): View
    {
        return view('formacion.cursos.index', [
            // withQueryString: los enlaces de página conservan los filtros.
            'cursos' => $this->consulta->listado($request->busqueda(), $request->familia())->withQueryString(),
            'familias' => $this->consulta->familias(),
            'busqueda' => $request->busqueda(),
            'familia' => $request->familia(),
        ]);
    }

    public function edit(CursoCatalogo $curso): View
    {
        return view('formacion.cursos.edit', [
            'curso' => $curso,
            'familias' => $this->consulta->familias(),
            'niveles' => $this->consulta->niveles(),
            'ediciones' => $this->consulta->numeroEdiciones($curso),
        ]);
    }

    public function update(ActualizarCursoRequest $request, CursoCatalogo $curso, ActualizarCurso $servicio): RedirectResponse
    {
        // validated(): solo los campos que tienen regla en el FormRequest. Nada más llega al servicio.
        $guardado = $servicio->actualizar($curso->id, $request->validated());

        // Post/Redirect/Get: tras guardar se redirige. Si el usuario recarga la página, no se envía otra vez.
        return redirect()->route('formacion.cursos.index')
            ->with('exito', "Curso «{$guardado->nombre}» guardado.");
    }
}
