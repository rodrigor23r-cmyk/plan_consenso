
<?php

use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Admin\RolAccesoController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Comercial\CatalogoNecesidadesController;
use App\Http\Controllers\Comercial\EncargoController;
use App\Http\Controllers\Comercial\PropuestaController;
use App\Http\Controllers\DashboardCalendarioController;
use App\Http\Controllers\DashboardConsultoraController;
use App\Http\Controllers\Documentacion\DocumentoArchivoController;
use App\Http\Controllers\DocumentosPdfController;
use App\Http\Controllers\Facturacion\FacturaDocumentoController;
use App\Http\Controllers\ModuloController;
use App\Http\Controllers\NotificacionesController;
use App\Http\Controllers\SeguimientoController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {

    Route::get('/login', [
        LoginController::class,
        'mostrarLogin',
    ])->name('login');

    Route::post('/login', [
        LoginController::class,
        'login',
    ])->name('login.submit');

});

Route::middleware(['auth', 'usuario.activo'])->group(function () {

    Route::get('/buscar-global/registros', \App\Http\Controllers\BuscadorGlobalController::class)
        ->middleware('throttle:90,1')->name('erp.buscador.registros');

    Route::prefix('notificaciones')->name('notificaciones.')->group(function () {
        $controlador = NotificacionesController::class;
        Route::get('/', [$controlador, 'index'])->name('index');
        Route::get('/resumen', [$controlador, 'resumen'])->name('resumen');
        Route::post('/leer-todas', [$controlador, 'leerTodas'])->name('leer-todas');
        Route::post('/{id}/leer', [$controlador, 'leer'])->whereNumber('id')->name('leer');
        Route::post('/{id}/abrir', [$controlador, 'abrir'])->whereNumber('id')->name('abrir');
    });

    Route::prefix('facturacion/facturas/{factura}/documento')
        ->name('facturacion.documentos.')
        ->group(function () {
            $controlador = FacturaDocumentoController::class;
            Route::get('/editar', [$controlador, 'editar'])
                ->middleware('permiso.operativo:facturas,editar')->name('editar');
            Route::put('/', [$controlador, 'actualizar'])
                ->middleware('permiso.operativo:facturas,editar')->name('actualizar');
            Route::get('/pdf', [$controlador, 'pdf'])
                ->middleware('permiso.operativo:facturas,ver')->name('pdf');
        });

    Route::get('/documentos/{documento}/archivo', [DocumentoArchivoController::class, 'descargar'])
        ->whereNumber('documento')->name('documentos.archivos.descargar');
    Route::get('/documentos/{documento}/archivo/{archivo}', [DocumentoArchivoController::class, 'descargar'])
        ->whereNumber('documento')->whereNumber('archivo')->name('documentos.archivos.version');

    // Documentos PDF comerciales. Autorización y alcance se comprueban en el controlador.
    Route::get('/comercial/propuestas/{id}/pdf', [DocumentosPdfController::class, 'propuesta'])
        ->whereNumber('id')->name('comercial.propuestas.pdf');
    Route::get('/comercial/encargos/{id}/pdf', [DocumentosPdfController::class, 'encargo'])
        ->whereNumber('id')->name('comercial.encargos.pdf');

    Route::get('/', [
        DashboardConsultoraController::class,
        'index',
    ])->name('inicio');

    Route::get('/seguimiento', [SeguimientoController::class, 'index'])->name('seguimiento.index');

    Route::get('/dashboard/eventos', [DashboardCalendarioController::class, 'eventos'])->name('dashboard.eventos');

    Route::redirect('/dashboard', '/')
        ->name('dashboard');

    Route::get('/modulos/{tabla}', [
        ModuloController::class,
        'index',
    ])
        ->middleware('permiso.modulo:ver')
        ->name('modulos.index');

    Route::get('/modulos/{tabla}/crear', [
        ModuloController::class,
        'create',
    ])
        ->middleware('permiso.modulo:crear')
        ->name('modulos.create');

    Route::post('/modulos/{tabla}', [
        ModuloController::class,
        'store',
    ])
        ->middleware('permiso.modulo:crear')
        ->name('modulos.store');

    Route::get('/modulos/{tabla}/{id}/editar', [
        ModuloController::class,
        'edit',
    ])
        ->middleware('permiso.modulo:editar')
        ->name('modulos.edit');

    Route::put('/modulos/{tabla}/{id}', [
        ModuloController::class,
        'update',
    ])
        ->middleware('permiso.modulo:editar')
        ->name('modulos.update');

    Route::delete('/modulos/{tabla}/{id}', [
        ModuloController::class,
        'destroy',
    ])
        ->middleware('permiso.modulo:eliminar')
        ->name('modulos.destroy');

    Route::post('/logout', [
        LoginController::class,
        'logout',
    ])->name('logout');

    Route::middleware('administrador')
        ->prefix('administracion')
        ->name('administracion.')
        ->group(function () {

            // Usuarios

            Route::get('/usuarios', [
                UsuarioController::class,
                'index',
            ])->name('usuarios.index');

            Route::get('/usuarios/crear', [
                UsuarioController::class,
                'create',
            ])->name('usuarios.create');

            Route::post('/usuarios', [
                UsuarioController::class,
                'store',
            ])->name('usuarios.store');

            Route::get('/usuarios/{usuario}/editar', [
                UsuarioController::class,
                'edit',
            ])->name('usuarios.edit');

            Route::put('/usuarios/{usuario}', [
                UsuarioController::class,
                'update',
            ])->name('usuarios.update');

            Route::get('/roles', [
                RolAccesoController::class,
                'index',
            ])->name('roles.index');

            Route::get('/roles/crear', [
                RolAccesoController::class,
                'create',
            ])->name('roles.create');

            Route::post('/roles', [
                RolAccesoController::class,
                'store',
            ])->name('roles.store');

            Route::get('/roles/{rol}/editar', [
                RolAccesoController::class,
                'edit',
            ])->name('roles.edit');

            Route::put('/roles/{rol}', [
                RolAccesoController::class,
                'update',
            ])->name('roles.update');

            Route::delete('/roles/{rol}', [
                RolAccesoController::class,
                'destroy',
            ])->name('roles.destroy');

            Route::get('/auditoria', [
                AuditoriaController::class,
                'index',
            ])->name('auditoria.index');

        });

    Route::prefix('comercial/encargos')
        ->name('comercial.encargos.')
        ->middleware('permiso.operativo:encargos,ver')
        ->group(function () {

            Route::get('/listado', [
                EncargoController::class,
                'index',
            ])->name('index');

            Route::get('/detalle/{id}', [
                EncargoController::class,
                'show',
            ])
                ->whereNumber('id')
                ->name('show');

            Route::post('/{id}/decidir', [
                EncargoController::class,
                'decidir',
            ])
                ->whereNumber('id')
                ->middleware('permiso.operativo:encargos,editar')->name('decidir');

            Route::delete('/{id}', [EncargoController::class, 'destroy'])
                ->whereNumber('id')
                ->middleware('permiso.operativo:encargos,eliminar')
                ->name('destroy');

        });

    Route::prefix('comercial/propuestas')
        ->name('comercial.propuestas.')
        ->middleware('permiso.operativo:propuestas,ver')
        ->group(function () {

            Route::get('/', [
                PropuestaController::class,
                'index',
            ])->name('index');

            Route::get('/catalogo-logistico', [CatalogoNecesidadesController::class, 'index'])->name('catalogo-logistico');

            Route::get('/crear', [
                PropuestaController::class,
                'create',
            ])->middleware('permiso.operativo:propuestas,crear')->name('create');

            Route::post('/', [
                PropuestaController::class,
                'store',
            ])->middleware('permiso.operativo:propuestas,crear')->name('store');

            Route::post('/{id}/destinatarios/{destinatario}/vincular', [
                PropuestaController::class,
                'vincularDestinatario',
            ])
                ->whereNumber('id')
                ->whereNumber('destinatario')
                ->middleware('permiso.operativo:propuestas,editar')->name('vincular');

            Route::post('/{id}/destinatarios/{destinatario}/preparar-encargo', [
                PropuestaController::class,
                'prepararEncargo',
            ])
                ->whereNumber('id')
                ->whereNumber('destinatario')
                ->middleware('permiso.operativo:encargos,crear')
                ->name('preparar-encargo');

            Route::get('/{id}/editar', [
                PropuestaController::class,
                'edit',
            ])
                ->whereNumber('id')
                ->middleware('permiso.operativo:propuestas,editar')->name('edit');

            Route::put('/{id}', [
                PropuestaController::class,
                'update',
            ])
                ->whereNumber('id')
                ->middleware('permiso.operativo:propuestas,editar')->name('update');

            Route::get('/{id}', [
                PropuestaController::class,
                'show',
            ])
                ->whereNumber('id')
                ->name('show');

        });

});

require __DIR__.'/logistica.php';
require __DIR__.'/cartera.php';
require __DIR__.'/cuenta.php';
require __DIR__.'/facturacion.php';
require __DIR__.'/formacion.php';
