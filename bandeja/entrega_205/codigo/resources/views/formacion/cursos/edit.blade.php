@extends('layouts.erp')
@section('titulo', 'Editar curso')
@section('contenido')
<link rel="stylesheet" href="{{ asset('css/formacion.css') }}?v={{ filemtime(public_path('css/formacion.css')) }}">

<div class="for-pagina for-estrecha">
    <header class="for-cabecera">
        <div>
            <h1>Editar curso</h1>
            <p>{{ $curso->nombre }}</p>
        </div>
    </header>

    {{-- $errors: del FormRequest (datos mal escritos) o del servicio (regla de negocio). --}}
    @if($errors->any())
        <x-erp.aviso tipo="error">
            <strong>No se ha guardado. Revisa estos datos:</strong>
            <ul class="for-lista-errores">
                @foreach($errors->all() as $mensaje)
                    <li>{{ $mensaje }}</li>
                @endforeach
            </ul>
        </x-erp.aviso>
    @endif

    {{-- Solo informa. Quien decide es el servicio (ActualizarCurso): la pantalla se puede saltar. --}}
    @if($ediciones > 0)
        <x-erp.aviso tipo="info">Este curso tiene {{ $ediciones }} {{ $ediciones === 1 ? 'edición' : 'ediciones' }}: sus horas no se pueden cambiar.</x-erp.aviso>
    @endif

    {{-- x-erp.formulario añade data-erp-formulario: los campos toman el estilo común del ERP. --}}
    <x-erp.formulario class="for-bloque" method="POST" action="{{ route('formacion.cursos.update', $curso) }}">
        @csrf
        {{-- Los formularios HTML solo envían GET o POST: @method le dice a Laravel que es un PUT. --}}
        @method('PUT')

        {{-- Los campos son los mismos que en el alta: están en _campos.blade.php. --}}
        @include('formacion.cursos._campos')

        <div class="for-acciones">
            <x-erp.accion type="submit" variante="primary">Guardar cambios</x-erp.accion>
            <x-erp.accion :href="route('formacion.cursos.index')">Cancelar</x-erp.accion>
        </div>
    </x-erp.formulario>
</div>
@endsection
