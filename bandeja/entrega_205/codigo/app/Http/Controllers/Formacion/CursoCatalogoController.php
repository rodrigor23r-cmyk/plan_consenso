<?php

namespace App\Http\Controllers\Formacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Formacion\ActualizarCursoRequest;
use App\Http\Requests\Formacion\FiltroCursosRequest;
use App\Http\Requests\Formacion\GuardarCursoRequest;
use App\Models\CursoCatalogo;
use App\Services\Formacion\ActualizarCurso;
use App\Services\Formacion\BorrarCurso;
use App\Services\Formacion\ConsultaCursos;
use App\Services\Formacion\CrearCurso;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas del catálogo de cursos: listado, alta, edición y borrado.
 *
 * El controlador solo coordina: recibe la petición ya autorizada (Policy en la ruta) y validada
 * (FormRequest), llama a un servicio y devuelve una vista o una redirección. No tiene consultas
 * ni reglas de negocio.
 *
 * - Si el servicio rechaza un cambio (ValidationException), Laravel vuelve solo al formulario
 *   con el mensaje en $errors. Por eso no hay try/catch.
 * - ConsultaCursos se usa en varias acciones: va en el constructor. CrearCurso, ActualizarCurso y
 *   BorrarCurso, cada uno solo en una: se inyectan en su método.
 */
final class CursoCatalogoController extends Controller
{
    public function __construct(private readonly ConsultaCursos $consulta) {}

    public function index(FiltroCursosRequest $request): View
    {
        return view('formacion.cursos.index', [
            // withQueryString: los enlaces de página conservan los filtros.
            'cursos' => $this->consulta->listado($request->busqueda(), $request->familia(), $request->activo())->withQueryString(),
            'familias' => $this->consulta->familias(),
            'busqueda' => $request->busqueda(),
            'familia' => $request->familia(),
            'activo' => $request->activo(),
        ]);
    }

    public function create(): View
    {
        return view('formacion.cursos.create', [
            // Un curso nuevo, sin guardar: rellena el formulario con los valores por defecto (activo).
            'curso' => new CursoCatalogo(['activo' => true]),
            'familias' => $this->consulta->familias(),
            'niveles' => $this->consulta->niveles(),
        ]);
    }

    public function store(GuardarCursoRequest $request, CrearCurso $servicio): RedirectResponse
    {
        $curso = $servicio->crear($request->validated());

        return redirect()->route('formacion.cursos.index')
            ->with('exito', "Curso «{$curso->nombre}» dado de alta.");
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

    public function destroy(CursoCatalogo $curso, BorrarCurso $servicio): RedirectResponse
    {
        // Si el curso se ha usado, el servicio lanza ValidationException y Laravel vuelve
        // al listado con el motivo en $errors.
        $nombre = $servicio->borrar($curso->id);

        return redirect()->route('formacion.cursos.index')
            ->with('exito', "Curso «{$nombre}» borrado.");
    }
}
