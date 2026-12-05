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

        <div class="for-campos">
            {{-- old(): si la validación falla, el formulario vuelve con lo que se había escrito. --}}
            <label class="for-campo for-campo-ancho">Nombre
                <input name="nombre" maxlength="90" required value="{{ old('nombre', $curso->nombre) }}" @error('nombre') aria-invalid="true" @enderror>
                @error('nombre')<span class="erp-error">{{ $message }}</span>@enderror
            </label>

            <label class="for-campo for-campo-ancho">Descripción
                <textarea name="descripcion" maxlength="180" rows="3" required @error('descripcion') aria-invalid="true" @enderror>{{ old('descripcion', $curso->descripcion) }}</textarea>
                @error('descripcion')<span class="erp-error">{{ $message }}</span>@enderror
            </label>

            <label class="for-campo">Familia profesional
                <select name="familia_profesional_id" required @error('familia_profesional_id') aria-invalid="true" @enderror>
                    @foreach($familias as $opcion)
                        <option value="{{ $opcion->id }}" @selected((int) old('familia_profesional_id', $curso->familia_profesional_id) === $opcion->id)>{{ $opcion->nombre }}</option>
                    @endforeach
                </select>
                @error('familia_profesional_id')<span class="erp-error">{{ $message }}</span>@enderror
            </label>

            <label class="for-campo">Nivel
                <select name="nivel_curso_id" required @error('nivel_curso_id') aria-invalid="true" @enderror>
                    @foreach($niveles as $opcion)
                        <option value="{{ $opcion->id }}" @selected((int) old('nivel_curso_id', $curso->nivel_curso_id) === $opcion->id)>{{ $opcion->codigo }}</option>
                    @endforeach
                </select>
                @error('nivel_curso_id')<span class="erp-error">{{ $message }}</span>@enderror
            </label>

            <label class="for-campo">Horas
                <input type="number" name="horas" min="1" max="2000" step="1" required value="{{ old('horas', $curso->horas) }}"
                    @readonly($ediciones > 0) @error('horas') aria-invalid="true" @enderror>
                @error('horas')<span class="erp-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <div class="for-acciones">
            <x-erp.accion type="submit" variante="primary">Guardar cambios</x-erp.accion>
            <x-erp.accion :href="route('formacion.cursos.index')">Cancelar</x-erp.accion>
        </div>
    </x-erp.formulario>
</div>
@endsection
