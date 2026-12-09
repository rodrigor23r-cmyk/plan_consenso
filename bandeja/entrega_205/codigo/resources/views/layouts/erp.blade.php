
<!DOCTYPE html>
<html lang="es" data-theme="{{ \App\Support\PreferenciasUsuario::valores(auth()->user())['tema'] === 'oscuro' ? 'dark' : 'light' }}" data-tema="{{ \App\Support\PreferenciasUsuario::valores(auth()->user())['tema'] }}" data-densidad="{{ \App\Support\PreferenciasUsuario::valores(auth()->user())['densidad'] }}">
<head>
    <meta charset="UTF-8">
    <script src="{{ asset('js/erp-preferencias.js') }}?v={{ filemtime(public_path('js/erp-preferencias.js')) }}"></script>
    {{-- Confirmación única (fase 34). Sin defer: debe estar activa antes de que se pueda enviar cualquier formulario. --}}
    <script src="{{ asset('js/erp-confirmar.js') }}?v={{ filemtime(public_path('js/erp-confirmar.js')) }}"></script>
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="csrf-token"
          content="{{ csrf_token() }}">

    <title>@yield('titulo', 'ERP Consultoría')</title>

    {{-- Cargar los estilos antes de pintar el contenido evita FOUC. --}}
    @foreach (['erp.css', 'fluent-erp.css', 'erp-feedback.css', 'professional-forms.css', 'cartera.css'] as $hoja)
        <link rel="stylesheet" href="{{ asset('css/'.$hoja) }}?v={{ file_exists(public_path('css/'.$hoja)) ? filemtime(public_path('css/'.$hoja)) : '1' }}">
    @endforeach
    <link rel="stylesheet" href="{{ asset('css/erp-pagination.css') }}?v={{ file_exists(public_path('css/erp-pagination.css')) ? filemtime(public_path('css/erp-pagination.css')) : '1' }}">
    <style>
      /* La navegación oscura debe ganar a los estilos globales de Fluent. */
      .fluent-erp .sidebar { --sidebar-bg:#edf3fa; --sidebar-text:#20364f; --sidebar-muted:#647991; --sidebar-border:#cbd8e7; --sidebar-hover:#dce9f8; --sidebar-active:#d5e8ff; background:var(--sidebar-bg) !important; color:var(--sidebar-text) !important; width:260px; }
      html[data-theme="dark"] .fluent-erp .sidebar { --sidebar-bg:#17283f; --sidebar-text:#edf4ff; --sidebar-muted:#bdcde0; --sidebar-border:#405773; --sidebar-hover:#2a405d; --sidebar-active:#244b73; }
      .fluent-erp .sidebar .brand,.fluent-erp .sidebar .sidebar-nav,.fluent-erp .sidebar .sidebar-footer { background:var(--sidebar-bg) !important; }
      .fluent-erp .sidebar .brand strong,.fluent-erp .sidebar .user-info strong {color:var(--sidebar-text) !important;}
      .fluent-erp .sidebar .brand small,.fluent-erp .sidebar .user-info small {color:var(--sidebar-muted) !important;}
      .fluent-erp .sidebar .nav-label {color:var(--sidebar-muted) !important;}
      .fluent-erp .sidebar .nav-link,.fluent-erp .sidebar .nav-group > summary,.fluent-erp .sidebar .nav-submenu a {color:var(--sidebar-text) !important;opacity:1 !important;}
      .fluent-erp .sidebar .nav-submenu a.active,.fluent-erp .sidebar .nav-submenu a[aria-current="page"],.fluent-erp .sidebar .nav-link.active {background:var(--sidebar-active) !important;color:#123c78 !important;}
      .fluent-erp .sidebar .sidebar-nav {flex:1 1 auto;min-height:0;overflow-y:auto;}
      .fluent-erp .sidebar .sidebar-footer {display:block !important;flex:0 0 auto;position:relative;visibility:visible !important;opacity:1 !important;border-top:1px solid var(--sidebar-border);padding:14px 16px !important;}
      .fluent-erp .sidebar .sidebar-footer form {display:block;margin:10px 0 0;}
      .fluent-erp .sidebar .sidebar-footer .logout-btn {display:block !important;visibility:visible !important;opacity:1 !important;width:100%;min-height:38px;background:var(--sidebar-active) !important;color:#153d70 !important;border:1px solid var(--sidebar-border) !important;font-weight:700;cursor:pointer;}
      .fluent-erp .app-shell {margin-left:260px;}
      @media(max-width:900px){.fluent-erp .sidebar:not(.is-open){display:none}.fluent-erp .sidebar.is-open{display:flex}.fluent-erp .app-shell{margin-left:0}}
    </style>
    <link rel="stylesheet" href="{{ asset('css/erp-sidebar-dark.css') }}?v={{ filemtime(public_path('css/erp-sidebar-dark.css')) }}">
    {{-- Escala tipográfica común: menús, formularios, tablas, fichas y módulos. --}}
    <link rel="stylesheet" href="{{ asset('css/erp-tipografia-unificada.css') }}?v={{ file_exists(public_path('css/erp-tipografia-unificada.css')) ? filemtime(public_path('css/erp-tipografia-unificada.css')) : '1' }}">
    {{-- Tarjetas de indicadores unificadas en listados y fichas del ERP. --}}
    <link rel="stylesheet" href="{{ asset('css/erp-indicadores.css') }}?v={{ file_exists(public_path('css/erp-indicadores.css')) ? filemtime(public_path('css/erp-indicadores.css')) : '1' }}">
    {{-- Transiciones entre páginas: conserva visualmente menú y cabecera sin interceptar enlaces. --}}
    <link rel="stylesheet" href="{{ asset('css/erp-navegacion-suave.css') }}?v={{ file_exists(public_path('css/erp-navegacion-suave.css')) ? filemtime(public_path('css/erp-navegacion-suave.css')) : '1' }}">
    <link rel="stylesheet" href="{{ asset('css/erp-sidebar-profesional.css') }}?v={{ file_exists(public_path('css/erp-sidebar-profesional.css')) ? filemtime(public_path('css/erp-sidebar-profesional.css')) : '1' }}">
    <link rel="stylesheet" href="{{ asset('css/erp-notificaciones.css') }}">
    <link rel="stylesheet" href="{{ asset('css/erp-preferencias.css') }}?v={{ filemtime(public_path('css/erp-preferencias.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-usuarios.css') }}?v={{ filemtime(public_path('css/erp-usuarios.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-estados.css') }}?v={{ filemtime(public_path('css/erp-estados.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-acciones.css') }}?v={{ filemtime(public_path('css/erp-acciones.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-tablas.css') }}?v={{ filemtime(public_path('css/erp-tablas.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-filtros.css') }}?v={{ filemtime(public_path('css/erp-filtros.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-formularios.css') }}?v={{ filemtime(public_path('css/erp-formularios.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-modales.css') }}?v={{ filemtime(public_path('css/erp-modales.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-confirmar.css') }}?v={{ filemtime(public_path('css/erp-confirmar.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-avisos.css') }}?v={{ filemtime(public_path('css/erp-avisos.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-paneles-laterales.css') }}?v={{ filemtime(public_path('css/erp-paneles-laterales.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-pestanas.css') }}?v={{ filemtime(public_path('css/erp-pestanas.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erp-buscador.css') }}?v={{ filemtime(public_path('css/erp-buscador.css')) }}">
</head>

<body class="fluent-erp">
<a class="skip-link" href="#contenido">Saltar al contenido</a>

@php

$grupos = [
    'Gestión comercial' => ['empresas', 'propuestas', 'encargos'],
    'Proyectos y servicios' => ['proyectos', 'tipos_proyecto', 'trabajos'],
    'Recursos y logística' => ['logistica', 'almacenes', 'reservas_logistica'],
    'Gestión económica' => ['facturas', 'cobros', 'gastos'],
    'Organización interna' => ['personas', 'departamentos'],
    'Administración' => ['documentos'],
];

$buscadorModulos = [
    'empresas' => 'clientes cartera',
    'propuestas' => 'ofertas presupuestos comercial',
    'encargos' => 'servicios contratos',
    'proyectos' => 'proyecto planificación',
    'tipos_proyecto' => 'catálogo clasificación',
    'trabajos' => 'tareas centro de trabajo',
    'personas' => 'personal trabajadores empleados',
    'departamentos' => 'organización equipos',
    'logistica' => 'recursos inventario material',
];

$iconos = [
    'Gestión comercial' => '🏢',
    'Proyectos y servicios' => '📁',
    'Recursos y logística' => '📦',
    'Gestión económica' => '📊',
    'Organización interna' => '👥',
    'Administración' => '⚙️',
];

$titulosModulos = [
'empresas' => 'Empresas',
'propuestas' => 'Propuestas comerciales',
'encargos' => 'Encargos',

'personas' => 'Personal',
'departamentos' => 'Departamentos',

'proyectos' => 'Proyectos',
'tipos_proyecto' => 'Tipos de proyecto',
'trabajos' => 'Centro de trabajos',

'facturas' => 'Facturas',
'cobros' => 'Cobros',
'gastos' => 'Gastos',

'logistica' => 'Recursos e inventario',
'almacenes' => 'Almacenes',
'espacios' => 'Espacios y salas',
'reservas_logistica' => 'Reservas de recursos',

'documentos' => 'Documentación',
];



$usuarioActual = auth()->user();

$esAdministrador =
$usuarioActual?->esAdministrador() ?? false;

$nombreUsuario =
$usuarioActual?->persona?->nombre
?? $usuarioActual?->email
?? 'Usuario';

$rolUsuario =
$usuarioActual?->rolAcceso?->nombre
?? 'Sin rol';




$moduloActual = request()->route('tabla');

if (!is_string($moduloActual)) {
$moduloActual = null;
}

if (request()->routeIs('comercial.propuestas.*')) {
$moduloActual = 'propuestas';
} elseif (request()->routeIs('cartera.contactos')) {
$moduloActual = 'contactos';
} elseif (request()->routeIs('cartera.empresas', 'cartera.empresa')) {
$moduloActual = 'empresas';
} elseif (request()->routeIs('comercial.encargos.*', 'cartera.encargos', 'cartera.encargo')) {
$moduloActual = 'encargos';
} elseif (request()->routeIs('proyectos.tipos.*')) {
$moduloActual = 'tipos_proyecto';
} elseif (request()->routeIs('proyectos.trabajos.*')) {
$moduloActual = 'trabajos';
} elseif (request()->routeIs('proyectos.personas.*')) {
$moduloActual = 'personas';
} elseif (request()->routeIs('proyectos.departamentos.*')) {
$moduloActual = 'departamentos';
} elseif (request()->routeIs('proyectos.*')) {
$moduloActual = 'proyectos';
} elseif (request()->routeIs('facturacion.facturas.*')) {
$moduloActual = 'facturas';
}


$enAdministracionUsuarios = request()->routeIs(
'administracion.usuarios.*'
);

$enAdministracionRoles = request()->routeIs(
'administracion.roles.*'
);

$enRegistroActividad = request()->routeIs(
'administracion.auditoria.*'
);



if (request()->routeIs('cuenta.index')) {
$tituloActual = 'Mi cuenta';
} elseif ($enAdministracionUsuarios) {
$tituloActual = 'Administración de usuarios';
} elseif ($enAdministracionRoles) {
$tituloActual = 'Roles y permisos';
} elseif ($enRegistroActividad) {
$tituloActual = 'Registro de actividad';
} elseif ($moduloActual !== null) {
$tituloActual =
$titulosModulos[$moduloActual] ?? 'Módulo';
} else {
$tituloActual = 'Dashboard';
}



if (request()->routeIs('logistica.espacios.*')) {
    $moduloActual = 'espacios';
} elseif (request()->routeIs('logistica.almacenes.*')) {
    $moduloActual = 'almacenes';
} elseif (request()->routeIs('logistica.reservas.*')) {
    $moduloActual = 'reservas_logistica';
} elseif (request()->routeIs('logistica.*')) {
    $moduloActual = 'logistica';
}
if ($moduloActual !== null) {
    $tituloActual = $titulosModulos[$moduloActual] ?? 'Módulo';
}

$configuracionERP = config('erp', []);
@endphp

<aside class="sidebar" id="menu-principal">

    {{-- MARCA --}}
    <div class="brand">

        <span class="brand-icon">
            E
        </span>

        <div>
            <strong>ERP Consultoría</strong>
            <small>{{ ucfirst((string) (auth()->user()?->rolAcceso?->nombre ?? 'Panel de gestión')) }}</small>
        </div>

    </div>

    {{-- NAVEGACIÓN --}}
    <nav class="sidebar-nav" id="erpSidebarNav">

        <a
            href="{{ route('inicio') }}"
            data-erp-buscar="dashboard principal" data-erp-buscar-titulo="Inicio" data-erp-buscar-grupo="General"
            class="nav-link {{ request()->routeIs('inicio') ? 'active' : '' }}"
        >
            🏠 Inicio
        </a>

        <div class="nav-label">
            ÁREAS DE GESTIÓN
        </div>

        @foreach($grupos as $grupo => $modulos)

        @php
        /*
        | Filtrar módulos por permisos RBAC.
        | La autorización real sigue en el middleware.
        */

        $modulosDisponibles = array_values(
        array_filter(
        $modulos,
        fn ($modulo) =>
        array_key_exists(
        $modulo,
        $configuracionERP
        )
        && (
        $usuarioActual
        ? $usuarioActual->puedeAccederModulo(
        $modulo,
        'ver'
        )
        : false
        )
        )
        );

        // Orden de navegación específico por perfil, sin conceder permisos nuevos.
        $ordenPorPerfil = [
            'coordinador' => ['proyectos','trabajos','encargos','reservas_logistica','empresas','propuestas'],
            'logistica' => ['logistica','almacenes','reservas_logistica','proyectos','trabajos'],
            'comercial' => ['empresas','propuestas','encargos','facturas','cobros','proyectos','trabajos'],
        ];
        $nombrePerfil = strtolower((string) ($usuarioActual?->rolAcceso?->nombre ?? ''));
        $prioridades = array_flip($ordenPorPerfil[$nombrePerfil] ?? []);
        usort($modulosDisponibles, fn ($a, $b) => ($prioridades[$a] ?? 100) <=> ($prioridades[$b] ?? 100));

        /*
        | Enlaces administrativos independientes.
        */

        $mostrarUsuarios =
        $grupo === 'Administración'
        && $esAdministrador
        && \Illuminate\Support\Facades\Route::has(
        'administracion.usuarios.index'
        );

        $mostrarRoles =
        $grupo === 'Administración'
        && $esAdministrador
        && \Illuminate\Support\Facades\Route::has(
        'administracion.roles.index'
        );

        $mostrarRegistroActividad =
        $grupo === 'Administración'
        && $esAdministrador
        && \Illuminate\Support\Facades\Route::has(
        'administracion.auditoria.index'
        );

        // Catálogo de cursos: no es una tabla del CRUD genérico. Lo decide CursoCatalogoPolicy.
        $mostrarCursos =
        $grupo === 'Gestión comercial'
        && \Illuminate\Support\Facades\Route::has('formacion.cursos.index')
        && ($usuarioActual?->can('viewAny', \App\Models\CursoCatalogo::class) ?? false);

        /*
        | Mantener abierto el grupo activo.
        */

        $mostrarContactos = $grupo === 'Gestión comercial'
            && in_array('empresas', $modulosDisponibles, true)
            && $usuarioActual?->puedeAccederModulo('personas', 'ver')
            && \Illuminate\Support\Facades\Route::has('cartera.contactos');

        $grupoActivo = ($mostrarContactos && request()->routeIs('cartera.contactos')) || in_array(
        $moduloActual,
        $modulosDisponibles,
        true
        ) || ($grupo === 'Recursos y logística' && request()->routeIs('logistica.compras.*', 'logistica.espacios.*', 'logistica.mantenimiento.*') && in_array('logistica', $modulosDisponibles, true))
        || ($mostrarCursos && request()->routeIs('formacion.cursos.*'));

        if (
        $grupo === 'Administración'
        && (
        ($mostrarUsuarios && $enAdministracionUsuarios)
        || ($mostrarRoles && $enAdministracionRoles)
        || (
        $mostrarRegistroActividad
        && $enRegistroActividad
        )
        )
        ) {
        $grupoActivo = true;
        }

        /*
        | Ocultar grupos sin módulos accesibles.
        */

        $mostrarGrupo =
        count($modulosDisponibles) > 0
        || $mostrarCursos
        || $mostrarUsuarios
        || $mostrarRoles
        || $mostrarRegistroActividad;
        @endphp

        {{-- Seguimiento es un espacio transversal, separado de las áreas y de Administración. --}}
        @if($grupo === 'Administración')
            <div class="nav-label" style="margin-top:20px;border-top:1px solid #415774;padding-top:15px">ESPACIO DE TRABAJO</div>
            <details class="nav-group {{ request()->routeIs('seguimiento.*') ? 'current-group' : '' }}" data-nav-group="Seguimiento">
                <summary><span>📅</span> Seguimiento</summary>
                <div class="nav-submenu">
                    <a href="{{ route('seguimiento.index') }}#trabajo" data-seguimiento-tab="trabajo" class="{{ request()->routeIs('seguimiento.*') ? 'active' : '' }}">Mi trabajo</a>
                    <a href="{{ route('seguimiento.index') }}#trabajos" data-seguimiento-tab="trabajos">Trabajos abiertos</a>
                    <a href="{{ route('seguimiento.index') }}#general" data-seguimiento-tab="general">Seguimiento general</a>
                </div>
            </details>
            <div class="nav-bottom-group">
                <div class="nav-label nav-label-configuracion">CONFIGURACIÓN</div>
        @endif

        @if($mostrarGrupo)

        <details
            class="nav-group {{ $grupoActivo ? 'current-group' : '' }} {{ $grupo === 'Administración' ? 'nav-admin' : '' }}"
            data-nav-group="{{ $grupo }}"
            {{ $grupoActivo ? 'open' : '' }}
        >

            <summary>
                        <span>
                            {{ $iconos[$grupo] ?? '📁' }}
                        </span>

                {{ $grupo }}
            </summary>

            <div class="nav-submenu">

                {{-- USUARIOS --}}
                @if($mostrarUsuarios)

                <a
                    href="{{ route('administracion.usuarios.index') }}"
                    data-erp-buscar="cuentas usuarios"
                    class="{{ $enAdministracionUsuarios ? 'active' : '' }}"
                >
                    Usuarios
                </a>

                @endif

                {{-- ROLES Y PERMISOS --}}
                @if($mostrarRoles)

                <a
                    href="{{ route('administracion.roles.index') }}"
                    data-erp-buscar="rbac autorización permisos"
                    class="{{ $enAdministracionRoles ? 'active' : '' }}"
                >
                    Roles y permisos
                </a>

                @endif

                {{-- REGISTRO DE ACTIVIDAD --}}
                @if($mostrarRegistroActividad)

                <a
                    href="{{ route('administracion.auditoria.index') }}"
                    data-erp-buscar="auditoría historial actividad"
                    class="{{ $enRegistroActividad ? 'active' : '' }}"
                >
                    Registro de actividad
                </a>

                @endif
        {{-- MÓDULOS DEL ERP --}}
                @foreach($modulosDisponibles as $modulo)
                {{-- Las reservas se gestionan dentro de Recursos e inventario. --}}
                @continue(in_array($modulo, ['reservas_logistica', 'almacenes'], true))

                @php

                $rutasEspecificas = [
'empresas' => ['ruta' => 'cartera.empresas', 'controlador' => \App\Http\Controllers\Comercial\CarteraController::class],
'encargos' => ['ruta' => 'comercial.encargos.index', 'controlador' => \App\Http\Controllers\Comercial\EncargoController::class],
'logistica' => ['ruta' => 'logistica.index', 'controlador' => \App\Http\Controllers\Logistica\PanelLogisticaController::class],
'propuestas' => ['ruta' => 'comercial.propuestas.index', 'controlador' => \App\Http\Controllers\Comercial\PropuestaController::class],
                'proyectos' => [
                'ruta' => 'proyectos.index',
                'controlador' => \App\Http\Controllers\Proyectos\ProyectoController::class,
                ],
                'tipos_proyecto' => [
                'ruta' => 'proyectos.tipos.index',
                'controlador' => \App\Http\Controllers\Proyectos\TipoProyectoController::class,
                ],
                'trabajos' => [
                'ruta' => 'proyectos.trabajos.index',
                'controlador' => \App\Http\Controllers\Proyectos\TrabajoController::class,
                ],
                'almacenes' => [
                'ruta' => 'logistica.almacenes.index',
                'controlador' => \App\Http\Controllers\Logistica\AlmacenController::class,
                ],
                'personas' => [
                'ruta' => 'proyectos.personas.index',
                'controlador' => \App\Http\Controllers\Proyectos\PersonaController::class,
                ],
                'departamentos' => [
                'ruta' => 'proyectos.departamentos.index',
                'controlador' => \App\Http\Controllers\Proyectos\DepartamentoController::class,
                ],
                'facturas' => [
                'ruta' => 'facturacion.facturas.index',
                'controlador' => \App\Http\Controllers\Facturacion\FacturaController::class,
                ],
                ];

                $rutaEspecifica = $rutasEspecificas[$modulo] ?? null;

                $usarRutaEspecifica = false;

                if ($rutaEspecifica !== null) {
                $nombreRuta = $rutaEspecifica['ruta'];
                $controlador = $rutaEspecifica['controlador'];

                $usarRutaEspecifica = \Illuminate\Support\Facades\Route::has($nombreRuta)
                && ($modulo === 'empresas' || (class_exists($controlador) && method_exists($controlador, 'index')));
                }

                $urlModulo = $usarRutaEspecifica
                    ? route($rutaEspecifica['ruta'])
                    : ($modulo === 'reservas_logistica' && \Illuminate\Support\Facades\Route::has('logistica.index')
                        ? route('logistica.index', ['vista' => 'reservas'])
                        : route('modulos.index', ['tabla' => $modulo]));
                @endphp

                <a
                    href="{{ $urlModulo }}"
                    @if(isset($buscadorModulos[$modulo])) data-erp-buscar="{{ $buscadorModulos[$modulo] }}" @endif
                    class="{{ ($moduloActual === $modulo && !($modulo === 'logistica' && request()->routeIs('logistica.compras.*', 'logistica.espacios.*', 'logistica.mantenimiento.*'))) ? 'active' : '' }}" {{ ($moduloActual === $modulo && !($modulo === 'logistica' && request()->routeIs('logistica.compras.*', 'logistica.espacios.*', 'logistica.mantenimiento.*'))) ? 'aria-current="page"' : '' }}
                >
                    {{
                    $titulosModulos[$modulo]
                    ?? ucwords(str_replace('_', ' ', $modulo))
                    }}
                </a>

                @if($modulo === 'empresas' && $mostrarContactos)
                    <a href="{{ route('cartera.contactos') }}" data-erp-buscar="contactos interlocutores clientes proveedores"
                       class="{{ request()->routeIs('cartera.contactos') ? 'active' : '' }}"
                       @if(request()->routeIs('cartera.contactos')) aria-current="page" @endif>Contactos</a>
                @endif

                @endforeach

                @if($mostrarCursos)
                    {{-- Formación: submenú plegable al final de Gestión comercial. Abierto en sus pantallas.
                         Sin data-nav-group: el script del menú no lo toca (solo recuerda los grupos principales). --}}
                    <details class="nav-group" @if(request()->routeIs('formacion.*')) open @endif>
                        <summary><span>🎓</span> Formación</summary>
                        <div class="nav-submenu" style="padding-left:12px">
                            <a href="{{ route('formacion.cursos.index') }}"
                                data-erp-buscar="formación cursos catálogo"
                               class="{{ request()->routeIs('formacion.cursos.*') ? 'active' : '' }}"
                               @if(request()->routeIs('formacion.cursos.*')) aria-current="page" @endif>
                                Catálogo de cursos
                            </a>
                        </div>
                    </details>
                @endif

                {{-- Compras comparte los permisos de Logística y no es una tabla del CRUD genérico. --}}
                @if($grupo === 'Recursos y logística'
                    && in_array('logistica', $modulosDisponibles, true)
                    && \Illuminate\Support\Facades\Route::has('logistica.compras.index'))
                    <a href="{{ route('logistica.compras.index') }}"
                        data-erp-buscar="pedidos solicitudes aprovisionamiento"
                       class="{{ request()->routeIs('logistica.compras.*') ? 'active' : '' }}"
                       @if(request()->routeIs('logistica.compras.*')) aria-current="page" @endif>
                        Compras y aprovisionamiento
                    </a>
                @endif
                @if($grupo === 'Recursos y logística' && \App\Services\MantenimientoLogisticaService::autorizado())
                    <a href="{{ route('logistica.mantenimiento.index') }}" data-erp-buscar="incidencias reparaciones mantenimiento" class="{{ request()->routeIs('logistica.mantenimiento.*') ? 'active' : '' }}" @if(request()->routeIs('logistica.mantenimiento.*')) aria-current="page" @endif>Incidencias y mantenimiento</a>
                @endif
                {{-- Almacenes y espacios: dos módulos distintos agrupados visualmente, con sus propios permisos. --}}
                @if($grupo === 'Recursos y logística'
                    && (in_array('almacenes', $modulosDisponibles, true)
                        || (in_array('logistica', $modulosDisponibles, true)
                            && \Illuminate\Support\Facades\Route::has('logistica.espacios.index'))))
                    <div class="nav-label" style="margin:12px 0 3px;font-size:10px;letter-spacing:.07em">ALMACENES Y ESPACIOS</div>
                    @if(in_array('almacenes', $modulosDisponibles, true)
                        && \Illuminate\Support\Facades\Route::has('logistica.almacenes.index'))
                        <a href="{{ route('logistica.almacenes.index') }}"
                            data-erp-buscar="almacén existencias stock"
                           class="{{ request()->routeIs('logistica.almacenes.*') ? 'active' : '' }}"
                           @if(request()->routeIs('logistica.almacenes.*')) aria-current="page" @endif>Almacenes</a>
                    @endif
                    @if(in_array('logistica', $modulosDisponibles, true)
                        && \Illuminate\Support\Facades\Route::has('logistica.espacios.index'))
                        <a href="{{ route('logistica.espacios.index') }}"
                            data-erp-buscar="salas reservas espacio"
                           class="{{ request()->routeIs('logistica.espacios.*') ? 'active' : '' }}"
                           @if(request()->routeIs('logistica.espacios.*')) aria-current="page" @endif>Espacios y salas</a>
                    @endif
                @endif

            </div>

        </details>

        @endif

        @if($grupo === 'Administración')
            </div>
        @endif

        @endforeach

    </nav>
    {{-- PIE DEL MENÚ --}}
    <div class="sidebar-footer">

        @auth

        <div class="user-info">

            <strong>
                {{ $nombreUsuario }}
            </strong>

            <small>
                {{ ucfirst($rolUsuario) }}
            </small>

        </div>

        <a href="{{ route('cuenta.index') }}" data-erp-buscar="perfil preferencias tema densidad" data-erp-buscar-grupo="General" class="logout-btn erp-cuenta-menu">Mi cuenta</a>

        @if(\Illuminate\Support\Facades\Route::has('logout'))

        <form
            method="POST"
            action="{{ route('logout') }}"
        >
            @csrf

            <button
                type="submit"
                class="logout-btn"
            >
                Cerrar sesión
            </button>

        </form>

        @endif

        @endauth

    </div>

</aside>

    {{-- El grupo de la ruta actual se abre desde Blade, antes de ejecutar JS.
         Solo se restaura el desplazamiento y las aperturas voluntarias. --}}
    <script>
    (() => {
        const nav = document.getElementById('erpSidebarNav');
        if (!nav) return;
        const key = 'erp:sidebar:consultoria:v1';
        const groups = [...nav.querySelectorAll('details[data-nav-group]')];
        let saved = {};
        try { saved = JSON.parse(sessionStorage.getItem(key) || '{}'); } catch (_) {}
        const openNames = Array.isArray(saved.open) ? saved.open : [];
        // Blade entrega abierta la sección actual. No cerrarla al restaurar
        // preferencias de otra página: producía un salto visible en el menú.
        // El enlace activo también sirve para rutas de módulos especializados.
        for (const group of groups) {
            const actual = group.classList.contains('current-group')
                || Boolean(group.querySelector('.nav-submenu a.active, .nav-submenu a[aria-current="page"]'));
            const debeAbrir = actual || (Array.isArray(saved.open) && openNames.includes(group.dataset.navGroup));
            if (group.open !== debeAbrir) group.open = debeAbrir;
        }
        let scrollPendiente = Number.isFinite(saved.scroll) ? Math.max(0, saved.scroll) : null;
        const restaurarScroll = () => {
            if (scrollPendiente === null || !nav.getClientRects().length) return;
            nav.scrollTop = scrollPendiente;
            scrollPendiente = null;
        };
        restaurarScroll();
        nav.addEventListener('erp:sidebar-open', restaurarScroll);
        window.matchMedia('(min-width: 901px)').addEventListener('change', restaurarScroll);
        let inicializando = true;
        queueMicrotask(() => { inicializando = false; });
        let queued = false;
        const persist = () => {
            if (queued || !nav.getClientRects().length) return;
            queued = true;
            requestAnimationFrame(() => {
                queued = false;
                if (!nav.getClientRects().length) return;
                try {
                    sessionStorage.setItem(key, JSON.stringify({
                        scroll: nav.scrollTop,
                        open: groups.filter(g => g.open).map(g => g.dataset.navGroup)
                    }));
                } catch (_) {}
            });
        };
        nav.addEventListener('scroll', persist, {passive: true});
        for (const group of groups) {
            group.addEventListener('toggle', () => {
                if (!inicializando) persist();
            });
        }
        const syncSeguimiento = () => {
            if (!window.location.pathname.replace(/\/$/, '').endsWith('/seguimiento')) return;
            const tab = ['trabajo','trabajos','general'].includes(location.hash.slice(1)) ? location.hash.slice(1) : 'trabajo';
            nav.querySelectorAll('[data-seguimiento-tab]').forEach(link => {
                const active = link.dataset.seguimientoTab === tab;
                link.classList.toggle('active', active);
                if (active) link.setAttribute('aria-current', 'page');
                else link.removeAttribute('aria-current');
            });
        };
        syncSeguimiento();
        window.addEventListener('hashchange', syncSeguimiento);
        // Guarda la posición exacta antes de seguir un enlace.
        const guardarAhora = () => {
            if (!nav.getClientRects().length) return;
            try { sessionStorage.setItem(key, JSON.stringify({
                scroll: nav.scrollTop,
                open: groups.filter(g => g.open).map(g => g.dataset.navGroup)
            })); } catch (_) {}
        };
        nav.addEventListener('click', e => {
            if (e.target.closest('a[href]')) guardarAhora();
        });
        nav.addEventListener('erp:sidebar-close', guardarAhora);
        window.addEventListener('pagehide', guardarAhora);
        // BFCache conserva el DOM y su posición: no restaurar la copia inicial.
    })();
    </script>


{{-- CONTENIDO PRINCIPAL --}}
<div class="app-shell">

    <header class="topbar">

        <button class="btn secondary mobile-menu" type="button" aria-controls="menu-principal" aria-expanded="false">Menú</button>
        <div class="topbar-left">

            <div class="breadcrumb">
                ERP Consultoría / {{ $tituloActual }}
            </div>

            <strong class="topbar-title">
                @yield('titulo', $tituloActual)
            </strong>

        </div>

        <div class="topbar-right">

            @auth

            <button type="button" class="erp-buscador-trigger" data-erp-buscador-abrir hidden aria-label="Buscar accesos del ERP" aria-haspopup="dialog" aria-controls="erp-buscador" aria-keyshortcuts="Control+Shift+k Meta+Shift+k" title="Buscar accesos (Ctrl + Shift + K)">
                <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <circle cx="10.5" cy="10.5" r="6.5"/>
                    <path d="m16 16 4 4"/>
                </svg>
                <span>Buscar</span>
                <kbd>Ctrl Shift K</kbd>
            </button>

            <form method="POST" action="{{ route('cuenta.tema.update') }}" class="erp-tema-rapido" data-tema-rapido>
                @csrf
                @method('PUT')
                <input type="hidden" name="tema" value="{{ \App\Support\PreferenciasUsuario::valores(auth()->user())['tema'] === 'oscuro' ? 'claro' : 'oscuro' }}">
                <button type="submit" class="erp-tema-rapido-boton" aria-label="Cambiar a modo oscuro" title="Cambiar tema">
                    <svg class="erp-tema-rapido-icono" viewBox="0 0 24 24" aria-hidden="true"></svg>
                </button>
            </form>
            <a class="erp-notif-bell" href="{{ route('notificaciones.index') }}" data-notif-resumen="{{ route('notificaciones.resumen') }}" aria-label="Centro de notificaciones" title="Notificaciones">
                <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                <span data-notif-contador hidden></span>
            </a>
            <a class="header-user erp-cuenta-acceso" href="{{ route('cuenta.index') }}" aria-label="Mi cuenta" title="Mi cuenta">

                <div class="header-user-info">

                    <strong>
                        {{ $nombreUsuario }}
                    </strong>

                    <small>
                        {{ ucfirst($rolUsuario) }}
                    </small>

                </div>

                <div class="avatar">
                    {{
                    mb_strtoupper(
                    mb_substr($nombreUsuario, 0, 1)
                    )
                    }}
                </div>

            </a>

            @else

            <span>ERP Consultoría</span>

            @endauth

        </div>

    </header>

    <main class="main-content" id="contenido">

        {{-- Notificaciones globales contextuales; los mensajes permanecen accesibles sin ocupar la cabecera. --}}
        <div id="erp-flash-data" hidden
             data-errors='@json($errors->all())'
             data-field-errors='@json($errors->messages())'
             data-success='@json(session('success') ?? session('exito') ?? session('mensaje') ?? '')'
             data-error='@json(session('error') ?? '')'></div>

        {{-- CONTENIDO DE LA PÁGINA --}}
        @yield('contenido')

    </main>

</div>


@auth
    <x-erp.buscador />
@endauth

<script src="{{ asset('js/erp-buscador.js') }}?v={{ filemtime(public_path('js/erp-buscador.js')) }}" defer></script>

<script src="{{ asset('js/erp-contexto.js') }}?v={{ filemtime(public_path('js/erp-contexto.js')) }}" defer></script>

<script src="{{ asset('js/erp-feedback.js') }}" defer></script>

<script src="{{ asset('js/professional-forms.js') }}" defer></script>
<style>
.erp-context-notice{position:fixed;z-index:99999;max-width:min(360px,calc(100vw - 24px));min-width:220px;padding:12px 14px;background:#fff;color:#8b1d28;border:1px solid #e9a5ad;border-left:4px solid #c43545;border-radius:10px;box-shadow:0 10px 32px #17233b30;display:flex;align-items:start;gap:12px;font:500 13px/1.45 system-ui,sans-serif}
.erp-context-notice button{border:0;background:transparent;color:inherit;font-size:20px;cursor:pointer;margin-left:auto;line-height:1}
</style>
<script src="{{ asset('js/logistica-panel.js') }}" defer></script>

<script src="{{ asset('js/cartera.js') }}" defer></script>
<script src="{{ asset('js/erp-notificaciones.js') }}" defer></script>
<script src="{{ asset('js/erp-usuarios.js') }}?v={{ filemtime(public_path('js/erp-usuarios.js')) }}" defer></script>
<script src="{{ asset('js/validacion-es.js') }}"></script>
</body>
</html>
