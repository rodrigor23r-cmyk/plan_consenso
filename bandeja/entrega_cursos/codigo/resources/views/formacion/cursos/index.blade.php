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
    </header>

    {{-- 'exito' llega con la redirección después de guardar (->with()). --}}
    @if(session('exito'))
        <x-erp.aviso tipo="success">{{ session('exito') }}</x-erp.aviso>
    @endif
    {{-- $errors: un filtro no válido (FiltroCursosRequest) vuelve aquí con el mensaje. --}}
    @if($errors->any())
        <x-erp.aviso tipo="error">{{ $errors->first() }}</x-erp.aviso>
    @endif

    <form class="erp-filtros erp-filtros-linea" action="{{ route('formacion.cursos.index') }}" method="GET">
        <label>Buscar
            <input type="search" name="q" maxlength="100" value="{{ $busqueda }}" placeholder="Nombre o descripción">
        </label>
        <label>Familia profesional
            <select name="familia">
                <option value="">Todas</option>
                @foreach($familias as $opcion)
                    <option value="{{ $opcion->id }}" @selected($familia === $opcion->id)>{{ $opcion->nombre }}</option>
                @endforeach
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
                    <th scope="col">Curso</th>
                    <th scope="col">Familia profesional</th>
                    <th scope="col">Nivel</th>
                    <th scope="col" class="erp-tabla-numero">Horas</th>
                    <th scope="col" class="erp-tabla-numero">Ediciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cursos as $curso)
                    <tr>
                        <td>
                            {{-- Solo quien puede editar (CursoCatalogoPolicy::update) ve el enlace. La ruta lo vuelve a comprobar. --}}
                            @can('update', $curso)
                                <a href="{{ route('formacion.cursos.edit', $curso) }}">{{ $curso->nombre }}</a>
                            @else
                                {{ $curso->nombre }}
                            @endcan
                            <span class="for-nota">{{ $curso->descripcion }}</span>
                        </td>
                        <td>{{ $curso->familia_profesional?->nombre ?? '—' }}</td>
                        <td>{{ $curso->nivel_curso?->codigo ?? '—' }}</td>
                        <td class="erp-tabla-numero">{{ $curso->horas }}</td>
                        <td class="erp-tabla-numero">{{ $curso->curso_edicions_count }}</td>
                    </tr>
                @empty
                    <x-erp.vacio :columnas="5">No hay cursos con estos filtros.</x-erp.vacio>
                @endforelse
            </tbody>
        </x-erp.tabla>
    </div>

    {{-- El paginador: "Anterior 1 2 Siguiente". Usa la vista común del ERP (vendor.pagination.erp). --}}
    {{ $cursos->links() }}
</div>
@endsection
