# Fase 1: que los catálogos de formación existan en una instalación real

> **SUSTITUIDO el 2026-12-03** por `2026-12-03_jorge_primeros_pasos.md` (PR 1). Allí está el mismo trabajo, más detallado y con una corrección: `up()` y `down()` van dentro de `DB::transaction`. Sin ella, un `down()` que choca con una FK deja vacías las tablas que ya había borrado (comprobado en MySQL 8.4).

Hola, Jorge. Esta es la siguiente issue después de fusionar la PR #155. Es corta, pero sin ella el módulo no funciona fuera de los tests.

## El problema

Tus catálogos (estados, familias, niveles, tipos de IVA, unidades) solo los carga `FormacionInicialSeeder`. Pero en el ERP **nadie ejecuta seeders**:

- `scripts/instalar.ps1` y `scripts/actualizar.ps1` solo ejecutan `php artisan migrate`, y al acabar dicen literalmente "No se han ejecutado seeders".
- La imagen de Docker y el CI también ejecutan solo `migrate`.

Resultado: en una instalación real las 7 tablas quedan **vacías**. La primera oferta que se intente guardar falla por la FK de `estado_oferta_id`, porque no existe el estado 1 (BORRADOR).

Los tests no lo detectan porque tu `setUp()` ejecuta el seeder a mano.

## Cómo lo hace el ERP

Los datos fijos que el código necesita van **dentro de una migración**. Ejemplo: `database/migrations/2026_11_13_093101_create_sistema_roles_acceso.php` crea `roles_acceso` y en la misma migración inserta administrador, responsable y empleado.

En Java/Spring sería lo mismo que meter los `INSERT` en un script de Flyway (`V19__catalogos.sql`) en vez de en un `data.sql` que solo se carga en desarrollo.

## Pasos

### 1. Issue y rama

- Issue: "Formación: cargar los catálogos en una migración".
- Rama desde `main` actualizado (con la #155 ya fusionada): `feature/issue-NNN-formacion-catalogos`.

### 2. Una migración nueva con los datos

**No edites las 18 migraciones de la #155:** ya están en `main`, y una migración fusionada no se toca. Crea una nueva, con la fecha del día para que vaya después de las tuyas:

```
php artisan make:migration cargar_catalogos_formacion
```

Contenido (los datos son los de tu seeder, pero con **nombres de columna explícitos**, no por posición):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Datos fijos de los catálogos de formación.
 * Van en una migración porque instalar.ps1, actualizar.ps1 y Docker solo ejecutan `migrate`.
 * Los ids son fijos: el código los usará (por ejemplo, estado_oferta 1 = BORRADOR).
 */
return new class extends Migration
{
    private const CATALOGOS = [
        'estado_curso' => [
            ['id' => 1, 'codigo' => 'ALTA'],
            ['id' => 2, 'codigo' => 'BAJA'],
        ],
        'estado_matricula' => [
            ['id' => 0, 'codigo' => 'EN CURSO'],
            ['id' => 1, 'codigo' => 'ACEPTADA'],
            ['id' => 2, 'codigo' => 'CANCELADA'],
        ],
        'estado_oferta' => [
            ['id' => 1, 'codigo' => 'BORRADOR'],
            ['id' => 2, 'codigo' => 'ENVIADO'],
            ['id' => 3, 'codigo' => 'ACEPTADO'],
            ['id' => 4, 'codigo' => 'RECHAZADO'],
            ['id' => 5, 'codigo' => 'SUSTITUIDO'],
        ],
        'familia_profesional' => [
            ['id' => 1, 'codigo' => 'AGA', 'nombre' => 'Agraria'],
            // ... las 26 de tu seeder, con el mismo formato ...
            ['id' => 99, 'codigo' => '-', 'nombre' => 'Otros'],
        ],
        'nivel_curso' => [
            ['id' => 0, 'codigo' => '-'],
            ['id' => 1, 'codigo' => 'NIVEL 1'],
            ['id' => 2, 'codigo' => 'NIVEL 2'],
            ['id' => 3, 'codigo' => 'NIVEL 3'],
        ],
        'tipo_iva' => [
            ['id' => 1, 'codigo' => 'general', 'porcentaje_iva' => 21],
            ['id' => 2, 'codigo' => 'reducido', 'porcentaje_iva' => 10],
            ['id' => 3, 'codigo' => 'superreducido', 'porcentaje_iva' => 4],
            ['id' => 4, 'codigo' => 'exento', 'porcentaje_iva' => 0],
        ],
        'unidad_servicio' => [
            ['id' => 1, 'codigo' => 'hora'],
            ['id' => 2, 'codigo' => 'dia'],
            ['id' => 3, 'codigo' => 'alumno'],
            ['id' => 4, 'codigo' => 'alumno_dia'],
            ['id' => 5, 'codigo' => 'alumno_hora'],
            ['id' => 6, 'codigo' => 'grupo'],
            ['id' => 7, 'codigo' => 'ud'],
        ],
    ];

    public function up(): void
    {
        foreach (self::CATALOGOS as $tabla => $filas) {
            $columnas = array_keys($filas[0]);
            DB::table($tabla)->upsert($filas, ['id'], array_slice($columnas, 1));
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::CATALOGOS, true) as $tabla => $filas) {
            DB::table($tabla)->whereIn('id', array_column($filas, 'id'))->delete();
        }
    }
};
```

**Ojo: el tipo 5 (`especial`, 5 %) ya no está.** Se decidió en la fase 2: la propuesta del ERP solo admite 0, 4, 10 y 21, y el 5 % fue un tipo temporal que no se aplica a la formación.

Por qué así:
- **`upsert`:** si alguien ya ejecutó tu seeder en su base de datos, no falla por claves duplicadas; actualiza.
- **Columnas por nombre:** tu seeder asigna los valores por posición (`Schema::getColumnListing`). Si algún día se añade una columna en medio, los datos acaban en la columna equivocada sin dar error.
- **`down()`** borra solo esas filas. Si ya hay ofertas que las usan, la FK lo impide, y eso es lo que queremos: no perder datos.

### 3. Una sola fuente de datos: borrar el seeder

Si los datos están en la migración y también en el seeder, acabarán siendo distintos. Borra `database/seeders/FormacionInicialSeeder.php`.

**A partir de ahora, un catálogo nuevo o un estado nuevo es otra migración** (por ejemplo, `..._anadir_estado_oferta_caducada.php`), igual que un cambio de columna.

### 4. Ajustar tu test

En `FormacionEsquemaIssue131Test.php`:

1. **Quita el `setUp()` que llama al seeder** y el `use Database\Seeders\FormacionInicialSeeder;`. `RefreshDatabase` ya ejecuta todas las migraciones, incluida la nueva, así que los catálogos estarán cargados.
2. **Borra `test_el_seeder_se_puede_repetir_con_datos`:** ya no hay seeder.
3. **Renombra `test_el_seeder_carga_los_catalogos`** a `test_las_migraciones_cargan_los_catalogos`. Ahora es el test importante: demuestra que una base de datos recién migrada tiene los catálogos, sin ejecutar nada más. Si quieres, compara los totales exactos: 2, 3, 5, 26, 4, 4 y 7.

### 5. Comprobar

1. `php artisan test`: tiene que pasar todo. Yo lo he probado en una copia y salen 671 tests en verde y 2 saltados: uno menos que antes, el del seeder.
2. En una base de datos de pruebas MySQL (**nunca la de trabajo**):
   - `php artisan migrate` → las 7 tablas con 2, 3, 5, 26, 4, 4 y 7 filas, y las tildes bien ("Administración y Gestión");
   - `php artisan migrate:rollback --step=1` → las 7 tablas vacías;
   - `php artisan migrate` otra vez → vuelven las filas.

   Yo lo he probado así en MySQL 8.4 y funciona.

### 6. PR

- Que la descripción diga que **incluye datos**, no solo estructura, y que borra el seeder.
- **Que no la revises tú mismo:** pide la revisión a otra persona del grupo.

## Opcional (si te sobra tiempo)

**Constantes para los ids.** El código de la fase 4 tendrá que escribir "estado 1 = BORRADOR". Mejor que no aparezca un `1` suelto:

```php
class EstadoOferta extends Model
{
    public const BORRADOR = 1;
    public const ENVIADO = 2;
    public const ACEPTADO = 3;
    public const RECHAZADO = 4;
    public const SUSTITUIDO = 5;
    // ...
}
```

En Java sería un `enum` o unas `static final`. Haz lo mismo en `EstadoCurso` y `EstadoMatricula`.
