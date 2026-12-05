<?php

use App\Http\Controllers\Formacion\CursoCatalogoController;
use App\Models\CursoCatalogo;
use Illuminate\Support\Facades\Route;

/*
 * Catálogo de cursos. Cada petición pasa por estos filtros (middleware), en este orden:
 * - auth: hay que haber iniciado sesión; si no, Laravel redirige a /login.
 * - usuario.activo: la cuenta no puede estar desactivada (VerificarUsuarioActivo).
 * - can: CursoCatalogoPolicy decide si este usuario puede hacerlo. Va antes de validar el
 *   formulario y de llegar al controlador: a quien no tiene permiso no se le dice ni si los datos eran válidos.
 *
 * {curso} se convierte solo en un CursoCatalogo (route model binding). Si el id no existe: 404.
 */
Route::middleware(['auth', 'usuario.activo'])
    ->prefix('formacion/cursos')
    ->name('formacion.cursos.')
    ->group(function () {
        Route::get('/', [CursoCatalogoController::class, 'index'])
            ->can('viewAny', CursoCatalogo::class)->name('index');
        Route::get('/{curso}/editar', [CursoCatalogoController::class, 'edit'])
            ->whereNumber('curso')->can('update', 'curso')->name('edit');
        Route::put('/{curso}', [CursoCatalogoController::class, 'update'])
            ->whereNumber('curso')->can('update', 'curso')->name('update');
    });
