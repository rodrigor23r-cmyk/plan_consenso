@extends('layouts.erp')
@section('titulo', 'Nuevo curso')
@section('contenido')
<link rel="stylesheet" href="{{ asset('css/formacion.css') }}?v={{ filemtime(public_path('css/formacion.css')) }}">

<div class="for-pagina for-estrecha">
    <header class="for-cabecera">
        <div>
            <h1>Nuevo curso</h1>
            <p>Alta en el catálogo de cursos.</p>
        </div>
    </header>

    {{-- $errors: del FormRequest (datos mal escritos) o del servicio (código repetido a la vez). --}}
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

    <x-erp.formulario class="for-bloque" method="POST" action="{{ route('formacion.cursos.store') }}">
        @csrf

        {{-- Un curso nuevo no tiene ediciones: las horas se pueden escribir. --}}
        @include('formacion.cursos._campos', ['ediciones' => 0])

        <div class="for-acciones">
            <x-erp.accion type="submit" variante="primary">Dar de alta</x-erp.accion>
            <x-erp.accion :href="route('formacion.cursos.index')">Cancelar</x-erp.accion>
        </div>
    </x-erp.formulario>
</div>
@endsection
