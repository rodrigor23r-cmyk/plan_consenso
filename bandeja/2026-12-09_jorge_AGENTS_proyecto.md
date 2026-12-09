# ERP de la consultora: normas para el agente (módulo de formación, Jorge)

> Fichero personal de Jorge. **No se sube a GitHub**: está excluido en `.git/info/exclude`. Nunca lo añadas a un commit ni lo menciones en `.gitignore`.

## El proyecto

- ERP de una consultora que vende cursos y servicios a empresas. Laravel 13, PHP 8.4, MySQL 8.4 en Laragon (Windows). Vistas en Blade.
- Repositorio de equipo `campusedx/ERP_consultoria`. La aplicación está en la raíz: ahí se ejecutan `php artisan`, `composer` y `git`.
- Pruebas: `php artisan test`, con SQLite en memoria. La CI de GitHub ejecuta también SQLite (Ubuntu y Windows) y MariaDB.

## De quién es cada parte

Yo (Jorge) llevo **formación**. **No modifiques ficheros de otros sin preguntarme antes**: me dirás qué cambiarías y yo lo hablo con su responsable.

| Parte | Responsable | Dónde |
|---|---|---|
| **Formación** | **Jorge** | `app/Http/Controllers/Formacion`, `app/Http/Requests/Formacion`, `app/Services/Formacion`, `app/Policies/CursoCatalogoPolicy.php`, `routes/formacion.php`, `resources/views/formacion`, `public/css/formacion.css`; modelos `CursoCatalogo`, `CursoEdicion`, `CursoServicio`, `ItinerarioCatalogo`, `Oferta`, `LineaOferta`, `Servicio`, `Alumno`, `Matriculacion` y los catálogos (`EstadoCurso`, `EstadoOferta`, `EstadoMatricula`, `FamiliaProfesional`, `NivelCurso`, `TipoIva`, `UnidadServicio`); tests `tests/Feature/Formacion*` y `tests/Feature/CatalogoCursosTest.php` |
| Facturación | Rodrigo | `Facturacion` en `app/` y `resources/views/`, `app/Enums/TratamientoIva.php`, `app/Support/Dinero.php` |
| Comercial, sistema, logística, CI | Javier | `Comercial`, `Logistica`, `Admin`, `config/`, `.github/`, `app/Services/Comercial/FiscalidadPropuesta.php` |
| Proyectos y trabajos | Alberto | `Proyectos` |

Ficheros **compartidos** (`resources/views/layouts/erp.blade.php`, `routes/web.php`, `app/Models/Usuario.php`, `.gitignore`, `composer.*`): solo cambios mínimos, y avisando en el PR.

## Normas que no se pueden saltar

1. **Migraciones**
   - **Nunca edites una migración que ya está en `main`**: `migrate` no vuelve a ejecutarla y las bases de datos del equipo dejarían de coincidir con el código. Todo cambio va en una migración **nueva**.
   - Los datos fijos que el código necesita (estados, catálogos) van en una migración, no en un seeder: la instalación solo ejecuta `migrate`.
   - Nunca ejecutes `migrate:fresh`, `migrate:refresh`, `db:wipe` ni `db:seed` sobre la base de datos local: tiene datos.
2. **Dinero**
   - Nunca `float`. En la base de datos, `DECIMAL`; en los modelos, el cast `'decimal:2'`.
   - Para calcular, usa `App\Support\Dinero`, que trabaja en céntimos enteros: `aCentimos`, `aDecimal`, `multiplicar`, `iva`, `formatear`.
3. **IVA (contrato fiscal acordado con facturación y comercial)**
   - `tipo_iva` solo tiene estos códigos: `general` 21, `reducido` 10, `superreducido` 4, `exento` 0, `tipo_cero` 0 y `no_sujeto` 0.
   - No inventes tipos nuevos: facturación no los entendería. Los tests `FormacionIvaContratoTest` lo vigilan.
   - Una línea `exento`, `tipo_cero` o `no_sujeto` **necesita** su motivo (`linea_oferta.iva_motivo`). Sin motivo no se puede facturar.
4. **Capas**
   - ruta con middleware `auth`, `usuario.activo` y `can` (una Policy);
   - FormRequest para validar la forma de los datos;
   - un servicio en `app/Services/Formacion` para las reglas de negocio, con transacción si escribe;
   - un controlador fino, sin consultas ni reglas.

   Sigue el ejemplo del catálogo de cursos (`CursoCatalogoController`, `ConsultaCursos`, `ActualizarCurso`).
5. **Mensajes al usuario en español**, escritos en el FormRequest o en el servicio: el ERP no tiene traducciones de validación.

## Antes de dar algo por terminado

- **Un test por cada regla nueva**, en `tests/Feature`. Que falle si se quita la regla.
- `php artisan test` en verde. Si algo falla y no es de formación, dímelo: no lo arregles tú.
- `vendor\bin\pint --test` **solo sobre mis ficheros** (los que aparecen en `git status`). Nunca ejecutes `pint` sin rutas: reformatearía ficheros de otros.
- Si hay migración nueva, comprueba que `php artisan migrate` y `php artisan migrate:rollback --step=1` funcionan.

## Git y GitHub

- Una rama corta por tarea, desde `main` actualizado: `feature/issue-NNN-formacion-<tema>`.
- Commits en español con este formato: `feat(formacion): …`, `fix(formacion): …`, `test(formacion): …`.
- **Los commits, el push y el PR los hago yo.** Tú puedes proponerme:
  - qué ficheros van en cada commit;
  - el mensaje de cada commit;
  - el texto del PR: qué cambia, si hay migraciones y `Closes #NNN`.
- Nunca `git add .`: se añaden ficheros concretos. Nunca subir `.env`, `AGENTS.md` ni ficheros de `storage/`.
- **No ejecutes `/init`**: sobrescribiría este fichero.
