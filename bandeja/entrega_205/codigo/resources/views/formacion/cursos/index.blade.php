@extends('layouts.erp')
@section('titulo', 'Catálogo de cursos')
@section('contenido')
<link rel="stylesheet" href="{{ asset('css/formacion.css') }}?v={{ filemtime(public_path('css/formacion.css')) }}">

<div class="for-pagina">
    <header class="for-cabecera">
        <div>
            <h1>Catálogo de cursos</h1>
            <p>Cursos que se pueden ofrecer a los clientes, con su familia profesional, su nivel y sus horas.</p>
        </div>
        {{-- Solo quien puede dar de alta (CursoCatalogoPolicy::create) ve el botón. La ruta lo vuelve a comprobar. --}}
        @can('create', App\Models\CursoCatalogo::class)
            <x-erp.accion :href="route('formacion.cursos.create')" variante="primary">Nuevo curso</x-erp.accion>
        @endcan
    </header>

    {{-- 'exito' llega con la redirección después de guardar (->with()). --}}
    @if(session('exito'))
        <x-erp.aviso tipo="success">{{ session('exito') }}</x-erp.aviso>
    @endif
    {{-- $errors: un filtro no válido (FiltroCursosRequest) o un borrado rechazado (BorrarCurso) vuelven aquí con el mensaje. --}}
    @if($errors->any())
        <x-erp.aviso tipo="error">{{ $errors->first() }}</x-erp.aviso>
    @endif

    <form class="erp-filtros erp-filtros-linea" action="{{ route('formacion.cursos.index') }}" method="GET">
        <label>Buscar
            <input type="search" name="q" maxlength="100" value="{{ $busqueda }}" placeholder="Código, nombre o descripción">
        </label>
        <label>Familia profesional
            <select name="familia">
                <option value="">Todas</option>
                @foreach($familias as $opcion)
                    <option value="{{ $opcion->id }}" @selected($familia === $opcion->id)>{{ $opcion->nombre }}</option>
                @endforeach
            </select>
        </label>
        <label>Estado
            <select name="activo">
                <option value="">Todos</option>
                <option value="1" @selected($activo === true)>Activos</option>
                <option value="0" @selected($activo === false)>Inactivos</option>
            </select>
        </label>
        <x-erp.accion type="submit" variante="primary">Buscar</x-erp.accion>
        <x-erp.accion :href="route('formacion.cursos.index')">Limpiar</x-erp.accion>
    </form>

    <div class="erp-tabla-marco">
        <x-erp.tabla>
            <caption class="for-oculto">Cursos ({{ $cursos->total() }})</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Curso</th>
                    <th scope="col">Familia profesional</th>
                    <th scope="col">Nivel</th>
                    <th scope="col" class="erp-tabla-numero">Horas</th>
                    <th scope="col" class="erp-tabla-numero">Ediciones</th>
                    {{-- Columna de acciones solo para quien gestiona el catálogo: hoy, el administrador. --}}
                    @can('create', App\Models\CursoCatalogo::class)
                        <th scope="col"><span class="for-oculto">Acciones</span></th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse($cursos as $curso)
                    {{-- @class: añade la clase solo si se cumple la condición. Los inactivos salen en gris. --}}
                    <tr @class(['for-inactivo' => ! $curso->activo])>
                        <td>{{ $curso->codigo }}</td>
                        <td>
                            {{-- Solo quien puede editar (CursoCatalogoPolicy::update) ve el enlace. La ruta lo vuelve a comprobar. --}}
                            @can('update', $curso)
                                <a href="{{ route('formacion.cursos.edit', $curso) }}">{{ $curso->nombre }}</a>
                            @else
                                {{ $curso->nombre }}
                            @endcan
                            @unless($curso->activo)
                                <x-erp.estado tono="neutral">Inactivo</x-erp.estado>
                            @endunless
                            <span class="for-nota">{{ $curso->descripcion }}</span>
                        </td>
                        <td>{{ $curso->familia_profesional?->nombre ?? '—' }}</td>
                        <td>{{ $curso->nivel_curso?->codigo ?? '—' }}</td>
                        <td class="erp-tabla-numero">{{ $curso->horas }}</td>
                        <td class="erp-tabla-numero">{{ $curso->curso_edicions_count }}</td>
                        @can('create', App\Models\CursoCatalogo::class)
                            <td class="for-celda-accion">
                                {{-- Se ofrece en todos los cursos. Si el curso se ha usado, el servicio (BorrarCurso)
                                     no lo borra y la lista vuelve con el motivo: ediciones, itinerarios o ambos. --}}
                                @can('delete', $curso)
                                    {{-- data-erp-confirmar: el ERP pide confirmación antes de enviar (public/js/erp-confirmar.js, ya existente). --}}
                                    <form method="POST" action="{{ route('formacion.cursos.destroy', $curso) }}"
                                          data-erp-confirmar="¿Borrar el curso «{{ $curso->nombre }}»? No se puede deshacer.">
                                        @csrf
                                        {{-- Los formularios HTML solo envían GET o POST: @method le dice a Laravel que es un DELETE. --}}
                                        @method('DELETE')
                                        <x-erp.accion type="submit" variante="danger">Borrar</x-erp.accion>
                                    </form>
                                @endcan
                            </td>
                        @endcan
                    </tr>
                @empty
                    {{-- 8 columnas como máximo; colspan mayor que las reales no rompe la tabla. --}}
                    <x-erp.vacio :columnas="8">No hay cursos con estos filtros.</x-erp.vacio>
                @endforelse
            </tbody>
        </x-erp.tabla>
    </div>

    {{-- El paginador: "Anterior 1 2 Siguiente". Usa la vista común del ERP (vendor.pagination.erp). --}}
    {{ $cursos->links() }}
</div>
@endsection
