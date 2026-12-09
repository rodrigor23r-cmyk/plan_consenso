{{--
    Campos del curso, comunes a "Nuevo curso" (create) y "Editar curso" (edit).
    Recibe $curso (en el alta, uno sin guardar), $familias, $niveles y $ediciones (en el alta, 0).
    old(): si la validación falla, el formulario vuelve con lo que se había escrito.
--}}
<div class="for-campos">
    <label class="for-campo">Código
        <input name="codigo" maxlength="20" required value="{{ old('codigo', $curso->codigo) }}" @error('codigo') aria-invalid="true" @enderror>
        @error('codigo')<span class="erp-error">{{ $message }}</span>@enderror
    </label>

    {{-- Una casilla sin marcar no se envía. El campo oculto va delante con 0: si la casilla está
         marcada, su 1 llega después y lo sustituye. Así "activo" llega siempre (GuardarCursoRequest). --}}
    <div class="for-campo for-casilla">
        <input type="hidden" name="activo" value="0">
        <label>
            <input type="checkbox" name="activo" value="1" @checked((bool) old('activo', $curso->activo))>
            Activo
        </label>
        <span class="for-nota">Un curso inactivo sigue en el catálogo, pero no admite ediciones nuevas.</span>
        @error('activo')<span class="erp-error">{{ $message }}</span>@enderror
    </div>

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
            {{-- En el alta no hay familia elegida: la primera opción, vacía, obliga a escoger una. --}}
            <option value="">Elige una familia</option>
            @foreach($familias as $opcion)
                <option value="{{ $opcion->id }}" @selected((int) old('familia_profesional_id', $curso->familia_profesional_id) === $opcion->id)>{{ $opcion->nombre }}</option>
            @endforeach
        </select>
        @error('familia_profesional_id')<span class="erp-error">{{ $message }}</span>@enderror
    </label>

    <label class="for-campo">Nivel
        <select name="nivel_curso_id" required @error('nivel_curso_id') aria-invalid="true" @enderror>
            <option value="">Elige un nivel</option>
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
