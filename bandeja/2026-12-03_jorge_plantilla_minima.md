# Jorge: la tabla que une cursos y servicios, en versión mínima (2026-12-03)

Hola, Jorge. Este es el camino corto: **una sola PR** con el código justo para tener la plantilla de servicios de cada curso. Son 4 ficheros y unas 90 líneas, casi todas para copiar y pegar.

**Está probado** en una copia del ERP:
- la suite completa da 0 fallos;
- funciona tanto si ya hiciste las PR 1 y 2 del documento largo como si no;
- en MySQL 8.4: migrar, deshacer y volver a migrar funciona.

## Qué es la plantilla

La tabla `curso_servicio` dice qué servicios lleva normalmente cada curso. Por ejemplo, Impresión 3D lleva Docencia, Impresora 3D (5 unidades) y Filamento. Más adelante, la pantalla de oferta la usará para crear sola las líneas de la oferta.

| Columna | Qué guarda |
|---|---|
| `curso_catalogo_id` | El curso |
| `servicio_id` | El servicio |
| `obligatorio` | Sí o no (por defecto, sí). Si es sí, el comercial no podrá quitar la línea |
| `cantidad_defecto` | Solo para la unidad `ud`; por ejemplo, 5 impresoras. En las demás unidades, vacía |
| `por_consumo` | Sí o no (por defecto, no). Si es sí, la línea se factura según lo que se consuma de verdad |
| `orden` | El orden de las líneas |

## Lo demás puede esperar

El documento largo (`2026-12-03_jorge_primeros_pasos.md`) sigue valiendo como referencia, pero **nada de allí hace falta para esto**:
- **PR 1 (catálogos en una migración):** hace falta antes de instalar en un servidor real. En desarrollo, el seeder sigue funcionando.
- **PR 2 (casts, retirar tablas, columnas nuevas):** hace falta antes de empezar la pantalla de oferta.
- **PR 3:** esta versión mínima la **sustituye**.

---

## Paso 1: issue, aviso y rama

1. En GitHub, crea la issue con la plantilla de siempre. Título: `Formación: plantilla de servicios por curso`. Apunta su número: aquí aparece como **NNN**.
2. Avisa a Javier: "Voy a añadir una tabla nueva, `curso_servicio`. Issue #NNN."
3. En PowerShell, dentro de la carpeta del ERP:

```powershell
git switch main
git pull
git switch -c feature/issue-NNN-formacion-plantilla-curso
```

## Paso 2: la migración

```powershell
php artisan make:migration create_curso_servicio_table
```

Abre el fichero que ha creado en `database/migrations`, borra su contenido y pega:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Plantilla: qué servicios lleva normalmente cada curso del catálogo.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curso_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_catalogo_id')->constrained('curso_catalogo');
            $table->foreignId('servicio_id')->constrained('servicio');
            $table->boolean('obligatorio')->default(true);
            $table->decimal('cantidad_defecto', 10, 2)->nullable(); // solo para la unidad "ud"
            $table->boolean('por_consumo')->default(false);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();

            $table->unique(['curso_catalogo_id', 'servicio_id']); // un servicio, una vez por curso
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curso_servicio');
    }
};
```

Dos atajos de Laravel que ahorran líneas (el resto del ERP también los usa):
- **`foreignId(...)->constrained(...)`** crea en una sola línea la columna, su índice y la FK.
- **`unique([...])`** impide meter el mismo servicio dos veces en un curso.

## Paso 3: el modelo

Crea el fichero `app/Models/CursoServicio.php` y pega:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Una fila de la plantilla de un curso: un servicio que el curso lleva normalmente.
class CursoServicio extends Model
{
    protected $table = 'curso_servicio';

    protected $fillable = ['curso_catalogo_id', 'servicio_id', 'obligatorio', 'cantidad_defecto', 'por_consumo', 'orden'];

    protected $casts = [
        'obligatorio' => 'bool',
        'cantidad_defecto' => 'decimal:2',
        'por_consumo' => 'bool',
    ];

    public function servicio()
    {
        return $this->belongsTo(Servicio::class);
    }
}
```

Los `$casts` hacen que `obligatorio` y `por_consumo` se lean como `true` o `false`, y la cantidad como texto exacto (`"5.00"`), nunca como `float`.

## Paso 4: la relación en el curso

Abre `app/Models/CursoCatalogo.php` y, al final, **antes de la última `}`**, añade:

```php
	public function curso_servicios()
	{
		return $this->hasMany(CursoServicio::class)->orderBy('orden');
	}
```

Con esto, `$curso->curso_servicios` devuelve la plantilla del curso, ya ordenada.

## Paso 5: el test

Crea el fichero `tests/Feature/FormacionPlantillaCursoTest.php` y pega:

```php
<?php

namespace Tests\Feature;

use App\Models\CursoCatalogo;
use App\Models\CursoServicio;
use App\Models\Servicio;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FormacionPlantillaCursoTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_curso_tiene_su_plantilla_de_servicios(): void
    {
        // Las filas de catálogo que hacen falta. Si ya existen, no hace nada.
        DB::table('familia_profesional')->insertOrIgnore(['id' => 99, 'codigo' => '-', 'nombre' => 'Otros']);
        DB::table('nivel_curso')->insertOrIgnore(['id' => 0, 'codigo' => '-']);
        DB::table('unidad_servicio')->insertOrIgnore([['id' => 1, 'codigo' => 'hora'], ['id' => 7, 'codigo' => 'ud']]);

        $curso = CursoCatalogo::create(['familia_profesional_id' => 99, 'nivel_curso_id' => 0, 'nombre' => 'Impresión 3D', 'descripcion' => 'Prueba', 'horas' => 50]);
        $docencia = Servicio::create(['unidad_servicio_id' => 1, 'nombre' => 'Docencia', 'descripcion' => 'Prueba', 'propio' => true]);
        $impresora = Servicio::create(['unidad_servicio_id' => 7, 'nombre' => 'Impresora 3D', 'descripcion' => 'Prueba', 'propio' => true]);

        CursoServicio::create(['curso_catalogo_id' => $curso->id, 'servicio_id' => $impresora->id, 'cantidad_defecto' => 5, 'orden' => 2]);
        CursoServicio::create(['curso_catalogo_id' => $curso->id, 'servicio_id' => $docencia->id, 'orden' => 1]);

        $plantilla = $curso->curso_servicios;

        $this->assertSame(['Docencia', 'Impresora 3D'], $plantilla->pluck('servicio.nombre')->all());
        $this->assertNull($plantilla[0]->cantidad_defecto);
        $this->assertSame('5.00', $plantilla[1]->cantidad_defecto);
        $this->assertTrue($plantilla[1]->obligatorio);  // valor por defecto
        $this->assertFalse($plantilla[1]->por_consumo); // valor por defecto

        // Un servicio no puede estar dos veces en el mismo curso.
        $this->expectException(QueryException::class);
        CursoServicio::create(['curso_catalogo_id' => $curso->id, 'servicio_id' => $docencia->id]);
    }
}
```

**Qué comprueba:**
- la plantilla sale en orden (la docencia se guardó la segunda, pero sale la primera);
- la cantidad se guarda bien;
- los valores por defecto se aplican;
- no se puede repetir un servicio en el mismo curso.

Las tres líneas de `insertOrIgnore` hacen que el test funcione tanto si ya tienes los catálogos en una migración como si no.

## Paso 6: probar

```powershell
php artisan test --filter=FormacionPlantillaCursoTest
```
Tiene que salir **1 passed**.

```powershell
php artisan test
```
Tarda un par de minutos. En la última línea **no puede haber ningún `failed`**.

Los tests usan una base de datos SQLite en memoria: **no tocan tu MySQL**.

## Paso 7: commit, push y PR

```powershell
git add app/Models database/migrations tests/Feature/FormacionPlantillaCursoTest.php
git status
```

Debe mostrar exactamente:
- 3 ficheros nuevos (`new file`): la migración, `CursoServicio.php` y el test;
- 1 modificado (`modified`): `CursoCatalogo.php`.

Si sale algo más, no lo subas: pregunta.

```powershell
git commit -m "feat(formacion): plantilla de servicios por curso (#NNN)"
git push -u origin feature/issue-NNN-formacion-plantilla-curso
```

En GitHub, pulsa **Compare & pull request**.

- **Descripción:**
  ```markdown
  Closes #NNN

  Tabla `curso_servicio` (plantilla de servicios de cada curso), modelo `CursoServicio`
  y relación `curso_servicios()` en `CursoCatalogo`. 1 test.
  ```
- **Revisor:** otra persona del grupo, **no tú**.
- **Espera a que el CI salga en verde.**

---

## Después: rellenar plantillas

Cuando la PR esté fusionada:

```powershell
git switch main
git pull
php artisan migrate
```

Hasta que haya una pantalla de catálogo, las plantillas se rellenan en HeidiSQL. Por ejemplo, para el curso de Impresión 3D (Docencia, 5 impresoras y filamento por consumo):

```sql
INSERT INTO curso_servicio (curso_catalogo_id, servicio_id, orden, cantidad_defecto, por_consumo) VALUES
(3, 1, 1, NULL, 0),
(3, 8, 2, 5, 0),
(3, 9, 3, NULL, 1);
```

Los números 3, 1, 8 y 9 son de ejemplo: pon los `id` de tu curso y tus servicios, que tienen que existir antes. `obligatorio` no se escribe porque por defecto ya es "sí".

## Si algo falla

| Mensaje | Qué hacer |
|---|---|
| `UNIQUE constraint failed` o `Duplicate entry` en `curso_servicio` | Ese servicio ya está en la plantilla de ese curso. Es lo esperado |
| `FOREIGN KEY constraint failed` o `Cannot add or update a child row` | El curso o el servicio no existe: revisa los `id` |
| Cualquier otro | No sigas: pregunta |
