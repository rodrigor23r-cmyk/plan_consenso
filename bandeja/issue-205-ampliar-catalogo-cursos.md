# Plan — Issue #205: ampliar catálogo de cursos (formación, Jorge)

Fecha: 2026-12-09  
Estado: plan acordado, pendiente de implementación (el usuario debe salir del modo Plan para ejecutar cambios de código).

## Objetivo
1. Alta de cursos.
2. Borrar un curso solo si no se ha usado: no tiene ediciones ni está en ningún itinerario. Si se ha usado, no se borra y se explica por qué.
3. Columna `codigo` en `curso_catalogo`, obligatoria y única.
4. Columna `activo` (por defecto verdadero). Un curso inactivo no admite ediciones nuevas y se distingue en el listado.

## Decisiones cerradas (con el usuario)
1. `codigo`: formato libre, obligatorio, único, máximo 20 caracteres.
2. Relleno de cursos existentes (en migración nueva): código provisional determinista `CUR-` + id con ceros (p. ej. `CUR-00001`). El administrador podrá cambiarlo luego.
3. Desactivar/activar: campo `activo` en formulario de alta y de edición; se reutiliza `update/create` (sin acción/ruta separada).
4. Borrado rechazado: mensaje que distingue el motivo (tiene ediciones / forma parte de un itinerario / ambos).
5. Listado: filtro para ver activos / inactivos / todos.
6. `codigo`: columna propia en el listado y el buscador `q` también busca por código (además de nombre y descripción).
7. Tests: todos en `tests/Feature/CatalogoCursosTest.php`.
8. Plantilla `curso_servicio` al borrar: se borra dentro de la misma transacción del servicio, solo cuando el curso no se ha usado; no se toca la FK.
9. Seeder de datos de prueba: sí, `database/seeders/FormacionDatosPruebaSeeder.php` (100 cursos, 100 ediciones). Las 100 ediciones se reparten sobre menos cursos: **20 cursos × 5 ediciones = 100** (los otros 80 cursos quedan sin ediciones). El agente no ejecuta `db:seed`.
10. Menú (layout compartido): submenú colapsable **"Formación"** al final del grupo **"Gestión comercial"**; dentro, el enlace mantiene el nombre **"Catálogo de cursos"**.

## Restricciones / normas a respetar
- No tocar migraciones que ya están en `main`. Todo cambio de esquema en migración nueva.
- Datos fijos que el código necesita → migración (no seeder). Los datos del seeder son de prueba, no fijos de funcionamiento.
- No ejecutar `migrate:fresh/refresh/db:wipe/db:seed` sobre la BD local (tiene datos). Comprobar migración con `migrate` y `migrate:rollback --step=1`.
- Dinero: nunca `float` (aquí no aplica; no hay campos de dinero nuevos). IVA/contrato fiscal no aplica.
- Capas: ruta (auth, usuario.activo, can/Policy) + FormRequest + servicio en `app/Services/Formacion` + controlador fino. Sin consultas/reglas en controlador.
- Mensajes al usuario en español (FormRequest/servicio).
- `resources/views/layouts/erp.blade.php` es compartido: cambio mínimo y avisar en el PR.
- No editar ficheros de otros responsables.
- Commits/push/PR los hace el usuario. No `git add .`, no tocar `.env`, no subir `AGENTS.md`.

## Plan fichero por fichero

### Nuevos
- `database/migrations/2026_12_09_130000_add_codigo_y_activo_a_curso_catalogo_table.php` (timestamp posterior al último; nombre exacto al crear)
  - `codigo`: nullable → rellenar existentes con `CONCAT('CUR-', LPAD(id, 5, '0'))` (determinista, único) → not null + unique (max 20).
  - `activo`: boolean default `true` (existentes quedan activos).
  - `down()` revierte (quita unique/columnas). Verificar migrate + rollback --step=1.
- `app/Http/Requests/Formacion/GuardarCursoRequest.php`
  - Alta: `codigo` required|string|max:20|unique:curso_catalogo,codigo; `nombre` required|string|max:90|unique; `descripcion` required|string|max:180; `horas` required|integer|min:1|max:2000; `familia_profesional_id`/`nivel_curso_id` required|integer|exists; `activo` boolean. Mensajes en castellano.
- `app/Services/Formacion/CrearCurso.php`
  - `crear(array $datos): CursoCatalogo` en transacción (`DB::transaction`).
- `app/Services/Formacion/BorrarCurso.php`
  - `borrar(int $cursoId)` en transacción + `lockForUpdate()`.
  - Comprueba uso: `curso_edicions()->exists()` y/o `itinerario_catalogos()->exists()`.
  - Si se ha usado: lanza `ValidationException` con motivo concreto (ediciones / itinerario / ambos).
  - Si no se ha usado: `$curso->curso_servicios()->delete()` y luego borra el curso (misma transacción). No se cambia la FK (ON DELETE NO ACTION).
- `resources/views/formacion/cursos/create.blade.php`
  - Formulario de alta (estructura como `edit.blade.php`), `activo` marcado por defecto.
- `database/seeders/FormacionDatosPruebaSeeder.php`
  - 100 cursos de prueba `CUR-T0001`..`CUR-T0100` (prefijo distinto a `CUR-00001` real; sin colisión), nombres únicos, familias/niveles válidos rotando, horas válidas, algunos inactivos.
  - 100 ediciones repartidas en 20 cursos × 5 (p. ej. `CUR-T0001`..`CUR-T0020`); 80 cursos quedan sin ediciones. Fechas coherentes, estados 1–6 rotando.
  - Idempotente (no duplica si ya existen códigos de prueba). NO ejecutar `db:seed` el agente; lo ejecuta el usuario donde sea seguro.

### Cambios
- `app/Models/CursoCatalogo.php`
  - Añadir `codigo`, `activo` a `$fillable`; `activo` => `boolean` en `$casts`.
  - Añadir `admiteEdicionesNuevas(): bool` (devuelve `$this->activo`).
  - Añadir scope `scopeActivos($query)` (`where('activo', true)`).
- `app/Policies/CursoCatalogoPolicy.php`
  - Añadir `create(Usuario $usuario): bool` solo administrador.
  - Añadir `delete(Usuario $usuario, CursoCatalogo $curso): bool` solo administrador.
  - `update` sigue cubriendo desactivar/activar (solo admin). `viewAny` sin cambios.
- `app/Http/Requests/Formacion/ActualizarCursoRequest.php`
  - Añadir `codigo` (max 20, unique ignorando el curso actual) y `activo` (boolean). Mensajes en castellano.
- `app/Http/Requests/Formacion/FiltroCursosRequest.php`
  - Añadir filtro `activo` (nullable; acepta `1`, `0`, vacío = todos). Tratar `"0"` con comparación explícita (no perderlo por falsy).
  - Búsqueda `q` se mantiene; el filtrado por `codigo` se aplica en el servicio de consulta.
- `app/Services/Formacion/ActualizarCurso.php`
  - Guardar también `codigo` y `activo`. Mantener regla de horas bloqueadas si tiene ediciones (regla de negocio en servicio, con transacción + lock).
- `app/Services/Formacion/ConsultaCursos.php`
  - `listado()`: filtrar por `activo` (todos/activos/inactivos) y buscar `q` en `nombre`, `descripcion` y `codigo`.
  - Mantener `with`, `withCount`, orden y paginación.
- `app/Http/Controllers/Formacion/CursoCatalogoController.php`
  - Añadir `create()` (vista con familias/niveles), `store(GuardarCursoRequest, CrearCurso)`, `destroy(CursoCatalogo, BorrarCurso)`.
  - `index` pasa filtro `activo`; controlador sigue fino (sin consultas/reglas).
- `routes/formacion.php`
  - Añadir `GET /crear` -> `create` (`can:create, CursoCatalogo::class`), `POST /` -> `store` (`can:create`), `DELETE /{curso}` -> `destroy` (`whereNumber` + `can:delete,curso`). Mantener middleware y rutas existentes.
- `resources/views/formacion/cursos/index.blade.php`
  - Columna `Código`. Marca visual de inactivo. Filtro Activos/Inactivos/Todos. Buscador por nombre/descripción/código.
  - Botón "Nuevo curso" visible con `@can('create', App\Models\CursoCatalogo::class)`.
  - Acción borrar visible con `@can('delete', $curso)` (formulario `DELETE` + `@csrf` + confirmación). La seguridad/regla real está en servicio+policy.
- `resources/views/formacion/cursos/edit.blade.php`
  - Campos `codigo` y `activo` (checkbox). Mantener aviso de horas si tiene ediciones.
- `public/css/formacion.css` (solo si hace falta)
  - Estilos mínimos para marca "Inactivo" y acción de borrado. (Fichero de formación.)
- `resources/views/layouts/erp.blade.php` (**COMPARTIDO — cambio mínimo, avisar en PR**)
  - Reemplazar el enlace directo "Catálogo de cursos" por un submenú colapsable etiquetado **"Formación"** al final del grupo "Gestión comercial".
  - Dentro de "Formación": enlace "Catálogo de cursos" (misma ruta `formacion.cursos.index`, mismo `active`/`aria-current`, `data-erp-buscar`).
  - Visibilidad por Policy (`viewAny` de `CursoCatalogo`); agrupar en `$mostrarFormacion` para futuras rutas.
  - Mantener el grupo abierto cuando `request()->routeIs('formacion.cursos.*')`; submenú abierto/activo en esa ruta.
  - No tocar nada más del layout.
- `tests/Feature/CatalogoCursosTest.php` (ampliar, mismo fichero)
  - Alta: admin crea curso (queda en BD con codigo y activo).
  - Alta: validaciones (codigo obligatorio/max 20/único, nombre único, campos obligatorios) con mensajes en castellano.
  - Permisos alta: no admin / comercial no puede crear (403).
  - Borrado: borra curso no usado (desaparece) y elimina sus filas `curso_servicio`.
  - Borrado: NO borra si tiene ediciones (mensaje con motivo; curso sigue).
  - Borrado: NO borra si está en itinerario (mensaje con motivo).
  - Borrado: NO borra si tiene ediciones e itinerario (mensaje distingue ambos motivos).
  - Permiso borrado: solo admin.
  - `activo` por defecto verdadero al crear.
  - Inactivo se distingue en el listado y filtro activos/inactivos/todos funciona.
  - Buscar por `codigo`.
  - Regla "inactivo no admite ediciones nuevas" cubierta en dominio: `admiteEdicionesNuevas()` false/true y scope `activos()` excluye inactivos (la regla real de creación de ediciones se aplicará en el servicio futuro de ediciones).
  - (Migración/columna) se valida indirectamente al correr en entorno de test refrescado; comprobar que cursos creados como antes quedan con `activo` por defecto y que `codigo` es obligatorio/único.

## Regla "curso inactivo no admite ediciones nuevas" (sin pantalla de ediciones aún)
- Regla de verdad: en el **servicio** que cree ediciones cuando exista (p. ej. `CrearCursoEdicion`), comprobar `admiteEdicionesNuevas()` y lanzar `ValidationException` con mensaje claro. Va en servicio porque depende del estado del dato al guardar.
- Preparado ahora: `CursoCatalogo::admiteEdicionesNuevas()` y scope `activos()` para que la futura UI liste solo activos.
- Test ahora: sobre modelo/scope (y listado). Test de integración de rechazo al crear edición se añadirá cuando exista esa funcionalidad.

## Orden de implementación (pasos pequeños, con parada)
1. Migración nueva + comprobar `php artisan migrate` y `php artisan migrate:rollback --step=1`.
2. Modelo (`fillable`, `casts`, `admiteEdicionesNuevas`, `scopeActivos`).
3. Policy (`create`, `delete`).
4. FormRequests (nuevo alta + ampliar edición + ampliar filtro).
5. Servicios (`CrearCurso`, `BorrarCurso`, ampliar `ActualizarCurso`/`ConsultaCursos`).
6. Rutas + controlador.
7. Vistas de formación (create, edit, index) + CSS mínimo si hace falta.
8. Layout compartido (`erp.blade.php`) — cambio mínimo, avisar en PR.
9. Tests + `php artisan test` completo + `vendor\bin\pint --test` solo sobre ficheros tocados.
10. Seeder `FormacionDatosPruebaSeeder.php` (crearlo; NO ejecutarlo).

## Notas operativas
- No ejecutar `git commit`, `git push`, `git add .`, ni crear/cambiar rama sin pedirlo.
- No leer/mostrar/modificar `.env` ni secretos.
- No ejecutar `pint` sin rutas.
- No ejecutar `migrate:fresh/refresh/db:wipe/db:seed`.
- El PR (cuando el usuario lo haga) debe avisar del cambio en `resources/views/layouts/erp.blade.php` (fichero compartido) y mencionar la migración nueva y `Closes #205`.
