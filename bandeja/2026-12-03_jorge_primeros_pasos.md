# Jorge: primeros pasos, uno a uno (2026-12-03)

Hola, Jorge. Este documento explica, paso a paso y con el código completo, lo primero que hay que hacer en formación ahora que tu modelo está en `main` (PR #155). No depende de nadie: puedes empezar ya.

**Qué sustituye:**
- **El documento de la fase 1** (`2026-12-02_fase1_catalogos_en_produccion.md`): se incluye aquí como PR 1, con una mejora. La migración usa una transacción, para que un `down()` que falle no deje los catálogos a medio borrar.
- **La antigua "fase 2"** ya no vale: el 3 de diciembre cambiaron las decisiones. El porqué está en `2026-12-03_formacion_erp_solucion.md` y el plan completo en `2026-12-03_para_jorge.md`.

**Son tres PR, una detrás de otra:**

| PR | Qué | Por qué |
|---|---|---|
| **1** | Catálogos en una migración y borrar el seeder | En una instalación real nadie ejecuta seeders: las tablas de catálogo quedarían vacías |
| **2** | Casts del dinero, retirar `material` y `contrato_docencia`, y añadir `linea_oferta.por_consumo` y `oferta.oferta_origen_id` | El dinero nunca en `float`, los recursos se gestionan en el ERP, liquidación por consumo y ofertas complementarias |
| **3** | Tabla `curso_servicio`: la plantilla de servicios de cada curso. **Sustituida** por la versión mínima: `2026-12-03_jorge_plantilla_minima.md` | Al elegir el curso, la oferta genera sola sus líneas con las cantidades calculadas. El comercial no tiene que acordarse de ninguna |

**Está todo probado.** Hice las tres PR en una copia del ERP:
- con las tres, la suite completa da 685 tests en verde, 1 saltado y 0 fallos;
- en MySQL 8.4: migrar, deshacer y volver a migrar funciona.

---

## Antes de empezar (solo una vez)

### A. Una base de datos de pruebas

Para probar las migraciones vas a migrar y deshacer cambios. **Nunca lo hagas en la base de datos con la que trabajas.** Crea una vacía:

1. Laragon → botón **Base de datos** (abre HeidiSQL).
2. Clic derecho en la conexión → **Crear nuevo** → **Base de datos**.
3. Nombre: `erp_pruebas_jorge`. Cotejamiento: `utf8mb4_unicode_ci`.

### B. Cómo apuntar Laravel a esa base de datos sin tocar el `.env`

En una terminal **PowerShell**, dentro de la carpeta del ERP:

```powershell
$env:DB_DATABASE = 'erp_pruebas_jorge'
$env:ERP_RETIRAR_FORMACION = 'CONFIRMO_BORRADO'
php artisan db:show
```

**Comprueba que en la línea `Database` pone `erp_pruebas_jorge`.** Si sale tu base de trabajo, ejecuta `php artisan config:clear` y repite `db:show`. **No sigas hasta verlo bien.**

- `DB_DATABASE` solo cambia la base de datos **en esa ventana**. Al cerrarla, todo vuelve a ser como siempre.
- `ERP_RETIRAR_FORMACION` hace falta porque una migración antigua de Javier (la que retiró su formación, del 23 de noviembre) se niega a ejecutarse en una base de datos real sin esa confirmación. En una base vacía de pruebas no se pierde nada.
- Si usas la terminal de Laragon (cmd) en vez de PowerShell, se escribe `set DB_DATABASE=erp_pruebas_jorge`.

Para volver a la normalidad, cierra la ventana o ejecuta:
```powershell
Remove-Item Env:\DB_DATABASE, Env:\ERP_RETIRAR_FORMACION
```

---

## PR 1: catálogos en una migración

### Por qué

Tus catálogos (estados, familias, niveles, tipos de IVA, unidades) solo los carga `FormacionInicialSeeder`. Pero `scripts/instalar.ps1`, `scripts/actualizar.ps1`, Docker y el CI **solo ejecutan `php artisan migrate`**. En una instalación real esas 7 tablas quedan vacías, y la primera oferta falla porque no existe el estado 1 (BORRADOR).

En el ERP, los datos fijos que el código necesita van dentro de una migración. Por ejemplo, `2026_11_13_093101_create_sistema_roles_acceso.php` crea los roles y los inserta. En Java sería meter los `INSERT` en un script de Flyway y no en un `data.sql` que solo se carga en desarrollo.

### Paso 1.1: partir de `main` actualizado

```powershell
git switch main
git pull
git status
```

`git status` tiene que decir `nothing to commit, working tree clean`. Si muestra cambios, **no sigas**: guárdalos antes (`git stash`) o pregunta.

### Paso 1.2: crear la issue en GitHub

En `campusedx/ERP_consultoria` → **Issues** → **New issue**. Título: `Formación: cargar los catálogos en una migración`. Texto (es la plantilla de `REPARTO_TRABAJO_ERP.md`):

```markdown
### Objetivo
Que los catálogos de formación (estado_curso, estado_matricula, estado_oferta, familia_profesional,
nivel_curso, tipo_iva, unidad_servicio) existan en cualquier instalación. Hoy solo los carga un seeder,
y instalar.ps1, actualizar.ps1, Docker y el CI solo ejecutan `migrate`.

### Responsable
Jorge

### Archivos o módulos afectados
- Migración nueva `cargar_catalogos_formacion` (solo datos)
- Se borra `database/seeders/FormacionInicialSeeder.php`
- `tests/Feature/FormacionEsquemaIssue131Test.php`

### Criterios de aceptación
- [ ] Una base de datos recién migrada tiene los catálogos (2, 3, 5, 26, 4, 4 y 7 filas).
- [ ] `migrate:rollback` los quita y `migrate` los vuelve a poner.
- [ ] Sin el tipo de IVA del 5 %.
- [ ] Tests en verde (SQLite y MariaDB en el CI).
- [ ] El PR está revisado por otra persona.
```

Apunta el número que le da GitHub. En este documento aparece como **NNN**.

### Paso 1.3: crear la rama

```powershell
git switch -c feature/issue-NNN-formacion-catalogos
```

(Cambia NNN por el número de la issue).

### Paso 1.4: crear la migración

**No edites las 18 migraciones de la #155:** ya están en `main` y puede que se hayan ejecutado en alguna instalación. Una migración fusionada no se toca nunca; lo que cambie va en una nueva.

```powershell
php artisan make:migration cargar_catalogos_formacion
```

Crea `database/migrations/2026_12_XX_XXXXXX_cargar_catalogos_formacion.php` (con la fecha y hora de ese momento). Ábrelo, **borra todo su contenido** y pega esto:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Datos fijos de los catálogos de formación.
 * Van en una migración porque instalar.ps1, actualizar.ps1, Docker y el CI solo ejecutan `migrate`.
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
            ['id' => 2, 'codigo' => 'AFD', 'nombre' => 'Actividades Físicas y Deportivas'],
            ['id' => 3, 'codigo' => 'ADG', 'nombre' => 'Administración y Gestión'],
            ['id' => 4, 'codigo' => 'ARG', 'nombre' => 'Artes Gráficas'],
            ['id' => 5, 'codigo' => 'ART', 'nombre' => 'Artes y Artesanías'],
            ['id' => 6, 'codigo' => 'COM', 'nombre' => 'Comercio y Marketing'],
            ['id' => 7, 'codigo' => 'EOC', 'nombre' => 'Edificación y Obra Civil'],
            ['id' => 8, 'codigo' => 'ELE', 'nombre' => 'Electricidad y Electrónica'],
            ['id' => 9, 'codigo' => 'ENA', 'nombre' => 'Energía y Agua'],
            ['id' => 10, 'codigo' => 'FME', 'nombre' => 'Fabricación Mecánica'],
            ['id' => 11, 'codigo' => 'HOT', 'nombre' => 'Hostelería y Turismo'],
            ['id' => 12, 'codigo' => 'IFC', 'nombre' => 'Informática y Comunicaciones'],
            ['id' => 13, 'codigo' => 'IMA', 'nombre' => 'Instalación y Mantenimiento'],
            ['id' => 14, 'codigo' => 'IMP', 'nombre' => 'Imagen Personal'],
            ['id' => 15, 'codigo' => 'IMS', 'nombre' => 'Imagen y Sonido'],
            ['id' => 16, 'codigo' => 'INA', 'nombre' => 'Industrias Alimentarias'],
            ['id' => 17, 'codigo' => 'MAM', 'nombre' => 'Madera, Mueble y Corcho'],
            ['id' => 18, 'codigo' => 'MAP', 'nombre' => 'Marítimo-Pesquera'],
            ['id' => 19, 'codigo' => 'QUI', 'nombre' => 'Química'],
            ['id' => 20, 'codigo' => 'SAN', 'nombre' => 'Sanidad'],
            ['id' => 21, 'codigo' => 'SEA', 'nombre' => 'Seguridad y Medio Ambiente'],
            ['id' => 22, 'codigo' => 'SSC', 'nombre' => 'Servicios Socioculturales y a la Comunidad'],
            ['id' => 23, 'codigo' => 'TCP', 'nombre' => 'Textil, Confección y Piel'],
            ['id' => 24, 'codigo' => 'TMV', 'nombre' => 'Transporte y Mantenimiento de Vehículos'],
            ['id' => 25, 'codigo' => 'VIC', 'nombre' => 'Vidrio y Cerámica'],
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
        DB::transaction(function (): void {
            foreach (self::CATALOGOS as $tabla => $filas) {
                $columnas = array_keys($filas[0]);
                DB::table($tabla)->upsert($filas, ['id'], array_slice($columnas, 1));
            }
        });
    }

    public function down(): void
    {
        // En una transacción: si una FK impide borrar una tabla, no se borra ninguna.
        DB::transaction(function (): void {
            foreach (array_reverse(self::CATALOGOS, true) as $tabla => $filas) {
                DB::table($tabla)->whereIn('id', array_column($filas, 'id'))->delete();
            }
        });
    }
};
```

**Qué hace cada parte:**
- **Columnas por nombre** (`'codigo' => 'ALTA'`): tu seeder asignaba los valores por posición (`Schema::getColumnListing`). Si algún día se añade una columna en medio, los datos acabarían en la columna equivocada sin dar error.
- **`upsert`** (insertar o actualizar): si alguien ya ejecutó tu seeder, no falla por claves duplicadas.
- **`down()`** borra solo esas filas. Si ya hay cursos u ofertas que las usan, la FK lo impide, y es lo que queremos: no perder datos.
- **`DB::transaction`**: lo comprobé en MySQL. Sin la transacción, un `down()` que choca con una FK deja vacías las tablas que le dio tiempo a borrar (unidades y tipos de IVA). Con ella, o se borra todo o nada.
- **No está el 5 % (`especial`).** La propuesta del ERP solo admite 0, 4, 10 y 21, y el 5 % fue un tipo temporal que no se aplica a la formación.

### Paso 1.5: borrar el seeder

Si los datos están en la migración y también en el seeder, acabarán siendo distintos. Una sola fuente:

```powershell
git rm database/seeders/FormacionInicialSeeder.php
git grep FormacionInicialSeeder
```

`git grep` solo debe encontrarlo en `tests/Feature/FormacionEsquemaIssue131Test.php`, que se arregla en el paso siguiente.

**A partir de ahora, un catálogo o un estado nuevo es otra migración**, igual que un cambio de columna.

### Paso 1.6: ajustar el test

Abre `tests/Feature/FormacionEsquemaIssue131Test.php`. Hay cuatro cambios.

**a) Borra esta línea** de los `use` de arriba:
```php
use Database\Seeders\FormacionInicialSeeder;
```

**b) En el comentario de la clase**, cambia
```php
 * Tablas de formación: migraciones + seeder.
```
por
```php
 * Tablas de formación: migraciones (los catálogos se cargan en una migración).
```

**c) Borra el `setUp()` entero:**
```php
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FormacionInicialSeeder::class);
    }
```
`RefreshDatabase` ya ejecuta todas las migraciones antes de cada test, incluida la nueva.

**d) Borra los dos tests del seeder**, `test_el_seeder_carga_los_catalogos` y `test_el_seeder_se_puede_repetir_con_datos`, y en su lugar pon este:

```php
    public function test_las_migraciones_cargan_los_catalogos(): void
    {
        $this->assertSame(2, EstadoCurso::count());
        $this->assertSame(3, EstadoMatricula::count());
        $this->assertSame(5, EstadoOferta::count());
        $this->assertSame(26, FamiliaProfesional::count());
        $this->assertSame(4, NivelCurso::count());
        $this->assertSame(4, TipoIva::count());
        $this->assertSame(7, UnidadServicio::count());

        $this->assertSame('BORRADOR', EstadoOferta::find(1)->codigo);
        $this->assertSame('Administración y Gestión', FamiliaProfesional::where('codigo', 'ADG')->value('nombre'));
        $this->assertSame('-', NivelCurso::find(0)->codigo);
        $this->assertSame(21, TipoIva::where('codigo', 'general')->value('porcentaje_iva'));
    }
```

Ahora es el test importante del PR: demuestra que una base de datos recién migrada tiene los catálogos sin ejecutar nada más. Los otros tres tests (`ofertaPrl`, matrícula y decimales) no se tocan.

### Paso 1.7: probar con los tests

```powershell
php artisan test --filter=FormacionEsquemaIssue131Test
```
Tienen que salir **4 passed**.

```powershell
php artisan test
```
La suite completa tarda unos 2 minutos. Mira la última línea: **no puede haber ningún `failed`**. El número de tests en verde rondará los 680 (cambia cuando entran otras PR).

Los tests usan SQLite en memoria, no tu MySQL, así que esto es seguro.

### Paso 1.8: probar en MySQL (base de pruebas)

En la terminal preparada en el apartado B, después de comprobar con `db:show` que apunta a `erp_pruebas_jorge`:

```powershell
php artisan migrate
```
La primera vez crea todo el ERP en la base vacía. Al final tiene que salir `cargar_catalogos_formacion ... DONE`.

En HeidiSQL, sobre `erp_pruebas_jorge`, ejecuta:
```sql
SELECT 'estado_curso' AS tabla, COUNT(*) AS filas FROM estado_curso
UNION ALL SELECT 'estado_matricula', COUNT(*) FROM estado_matricula
UNION ALL SELECT 'estado_oferta', COUNT(*) FROM estado_oferta
UNION ALL SELECT 'familia_profesional', COUNT(*) FROM familia_profesional
UNION ALL SELECT 'nivel_curso', COUNT(*) FROM nivel_curso
UNION ALL SELECT 'tipo_iva', COUNT(*) FROM tipo_iva
UNION ALL SELECT 'unidad_servicio', COUNT(*) FROM unidad_servicio;

SELECT nombre FROM familia_profesional WHERE id = 3;
```
Esperado: **2, 3, 5, 26, 4, 4, 7**, y "Administración y Gestión" con sus tildes bien.

Ahora deshaz y rehaz:
```powershell
php artisan migrate:rollback --step=1
```
Repite la consulta: todo a **0**.
```powershell
php artisan migrate
```
Repite la consulta: vuelven **2, 3, 5, 26, 4, 4, 7**.

### Paso 1.9: commit y push

```powershell
git add database/migrations tests/Feature/FormacionEsquemaIssue131Test.php
git status
```

`git status` debe mostrar **exactamente** tres cosas en verde:
- `new file:` la migración;
- `deleted:` el seeder;
- `modified:` el test.

Si sale algo más, no lo subas: pregunta.

```powershell
git commit -m "feat(formacion): cargar los catálogos en una migración (#NNN)"
git push -u origin feature/issue-NNN-formacion-catalogos
```

### Paso 1.10: abrir el PR

En GitHub saldrá el aviso de la rama recién subida → **Compare & pull request**.

- **Título:** `Formación: catálogos en una migración`
- **Descripción:**
  ```markdown
  Closes #NNN

  - Migración nueva `cargar_catalogos_formacion`: **incluye datos**, no solo estructura
    (los 7 catálogos de formación, ids fijos, upsert y down() en transacción).
  - Se borra `FormacionInicialSeeder`: los datos están solo en la migración.
  - Sin el tipo de IVA del 5 %.
  - Test: `test_las_migraciones_cargan_los_catalogos` sustituye a los dos tests del seeder.

  Probado: `php artisan test` en verde; en MySQL, migrate → rollback --step=1 → migrate con 2, 3, 5, 26, 4, 4 y 7 filas.
  ```
- **Reviewers:** otra persona del grupo, **no tú**.
- Espera a que el CI salga en verde (SQLite y MariaDB). Si falla, abre el detalle, corrige en la misma rama, y haz `git add`, `git commit` y `git push` otra vez.

---

## PR 2: ajustes del modelo tras las decisiones del 3 de diciembre

**Empieza cuando la PR 1 esté fusionada.** Las dos tocan el mismo test; si las haces a la vez, tendrás conflictos.

### Por qué

- **Casts:** `LineaOferta` convierte `cantidad` y `precio_unitario` a `float`. En el ERP el dinero nunca va en `float`: con `float`, `0.1 + 0.2` no da `0.3` exacto. Se usa `'decimal:2'`, que lo devuelve como texto exacto (`"50.00"`), igual que hace el ERP en sus modelos.
- **Retirar `material` y `contrato_docencia`:** se decidió que los recursos de un curso los gestiona el coordinador con las herramientas del ERP: almacén, compras, contrataciones externas y espacios. Esas dos tablas duplicaban eso. Formación se queda con catálogo, ediciones, alumnos y matrículas.
- **`linea_oferta.por_consumo`:** marca las líneas que se facturan según la cantidad real. Por ejemplo, si los manuales se presupuestan para 15 alumnos y vienen 18, se facturan 18 al precio aceptado.
- **`oferta.oferta_origen_id`:** si durante el curso el cliente pide algo nuevo (un día más, un servicio nuevo), se hace una **oferta complementaria** que apunta a la original y genera su propio encargo.

### Paso 2.1: avisar

Las normas del repositorio piden anunciar antes los cambios en migraciones. Crea la issue (paso 2.2) y avisa a Javier: "Voy a retirar `material` y `contrato_docencia` (vacías) y a añadir `linea_oferta.por_consumo` y `oferta.oferta_origen_id`. Issue #MMM."

### Paso 2.2: issue y rama

Issue con título `Formación: ajustes del modelo (casts, recursos en el ERP, por consumo, oferta complementaria)`:

```markdown
### Objetivo
Aplicar al modelo de formación las decisiones del 2026-12-03:
- dinero sin float en LineaOferta ('decimal:2');
- retirar material y contrato_docencia (los recursos se gestionan con el ERP);
- linea_oferta.por_consumo (liquidación por consumo real);
- oferta.oferta_origen_id (oferta complementaria).

### Responsable
Jorge

### Archivos o módulos afectados
- 2 migraciones nuevas
- Modelos LineaOferta, Oferta y CursoEdicion; se borran Material y ContratoDocencia
- tests/Feature/FormacionEsquemaIssue131Test.php

### Criterios de aceptación
- [ ] precio_unitario y cantidad se leen como texto con 2 decimales.
- [ ] material y contrato_docencia no existen tras migrar; rollback las vuelve a crear.
- [ ] La migración no borra las tablas si tienen datos.
- [ ] por_consumo vale false por defecto; oferta_origen_id admite nulos y tiene FK.
- [ ] Tests en verde (SQLite y MariaDB en el CI).
- [ ] El PR está revisado por otra persona.
```

Rama, desde `main` actualizado (que ya tiene la PR 1):
```powershell
git switch main
git pull
git switch -c feature/issue-MMM-formacion-ajustes-modelo
```

### Paso 2.3: casts del dinero

En `app/Models/LineaOferta.php`, dentro de `$casts`, cambia:
```php
		'cantidad' => 'float',
		'precio_unitario' => 'float',
```
por:
```php
		'cantidad' => 'decimal:2',
		'precio_unitario' => 'decimal:2',
```

**Ojo con reliese:** si vuelves a generar los modelos con reliese, pondrá `float` otra vez y recreará los modelos borrados. Después de generar, revisa siempre los casts y deshaz lo que no toque.

### Paso 2.4: retirar `material` y `contrato_docencia`

**No borres las migraciones `2026_12_02_000012_create_contrato_docencia_table.php` ni `2026_12_02_000014_create_material_table.php`.** Ya están en `main` y se han ejecutado. Además, la migración nueva las usa para deshacer.

**a) Crea la migración:**
```powershell
php artisan make:migration retirar_material_y_contrato_docencia
```
Borra el contenido del fichero creado y pega:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Los recursos de un curso (manuales, docentes externos, aulas...) se gestionan con las
 * herramientas del ERP: almacén, compras, contrataciones externas y espacios.
 * Decisión del 2026-12-03. Estas dos tablas de formación duplicaban eso y se retiran.
 */
return new class extends Migration
{
    private const TABLAS = [
        'material' => '2026_12_02_000014_create_material_table.php',
        'contrato_docencia' => '2026_12_02_000012_create_contrato_docencia_table.php',
    ];

    public function up(): void
    {
        // Por seguridad: si alguien ya ha metido datos, no se borran sin mirarlos antes.
        foreach (array_keys(self::TABLAS) as $tabla) {
            if (Schema::hasTable($tabla) && DB::table($tabla)->exists()) {
                throw new RuntimeException("La tabla {$tabla} tiene datos. Revísalos antes de retirarla.");
            }
        }

        foreach (array_keys(self::TABLAS) as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }

    public function down(): void
    {
        // Se vuelven a crear tal y como las creó la PR #155, ejecutando sus migraciones originales.
        foreach (self::TABLAS as $fichero) {
            $migracion = require database_path('migrations/'.$fichero);
            $migracion->up();
        }
    }
};
```

**Qué hace:**
- **`up()`** primero comprueba que las dos tablas están vacías. Si tienen alguna fila, se para con un mensaje y no borra nada. Lo probé metiendo un material: la migración se detiene.
- **`down()`** ejecuta otra vez el `up()` de tus migraciones originales. Así las tablas vuelven exactamente iguales (columnas, comentarios, índices y FK) sin copiar el código. Funciona porque cada fichero de migración devuelve un objeto (`return new class ...`), y `require` te da ese objeto.

**b) Borra los dos modelos:**
```powershell
git rm app/Models/Material.php app/Models/ContratoDocencia.php
```

**c) Quita sus relaciones de `app/Models/CursoEdicion.php`.** Borra estos dos métodos enteros:
```php
	public function contrato_docencia()
	{
		return $this->hasMany(ContratoDocencia::class);
	}
```
```php
	public function materials()
	{
		return $this->hasMany(Material::class);
	}
```

**d) Comprueba que no queda nada que los use:**
```powershell
git grep -n "Material::class"
git grep -n "ContratoDocencia"
```
No debe salir **nada**. Si sale algo, quítalo también.

### Paso 2.5: las dos columnas nuevas

**a) Crea la migración:**
```powershell
php artisan make:migration anadir_por_consumo_y_oferta_origen
```
Borra el contenido y pega:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Decisiones del 2026-12-03:
 * - linea_oferta.por_consumo: la línea se factura según la cantidad real (liquidación).
 * - oferta.oferta_origen_id: una oferta complementaria (cambio de alcance) apunta a la original.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('linea_oferta', function (Blueprint $table) {
            $table->boolean('por_consumo')->default(false)->after('vigente')
                ->comment('Verdadero si se factura según la cantidad real (liquidación)');
        });

        Schema::table('oferta', function (Blueprint $table) {
            $table->unsignedBigInteger('oferta_origen_id')->nullable()->after('encargos_id')
                ->comment('id de la oferta original, si esta es una oferta complementaria');

            $table->index('oferta_origen_id', 'fk_oferta_oferta1_idx');
            $table->foreign('oferta_origen_id', 'fk_oferta_oferta1')->references('id')->on('oferta')->onDelete('no action')->onUpdate('no action');
        });
    }

    public function down(): void
    {
        Schema::table('oferta', function (Blueprint $table) {
            $table->dropForeign('fk_oferta_oferta1');
            $table->dropIndex('fk_oferta_oferta1_idx');
            $table->dropColumn('oferta_origen_id');
        });

        Schema::table('linea_oferta', function (Blueprint $table) {
            $table->dropColumn('por_consumo');
        });
    }
};
```

Sigue tu estilo: comentario en cada columna y nombres de índice y FK como los de Workbench. **El orden del `down()` importa:** primero la FK, después el índice y por último la columna. Al revés, MySQL no deja borrar la columna.

**b) `app/Models/LineaOferta.php`:**
- en `$casts`, debajo de `'vigente' => 'int',`, añade `'por_consumo' => 'bool',`;
- en `$fillable`, debajo de `'vigente',`, añade `'por_consumo',`.

**c) `app/Models/Oferta.php`:**
- en `$casts`, debajo de `'encargos_id' => 'int',`, añade `'oferta_origen_id' => 'int',`;
- en `$fillable`, debajo de `'encargos_id',`, añade `'oferta_origen_id',`;
- al final de la clase, antes de la última `}`, añade:

```php
	/** La oferta original, si esta es complementaria. */
	public function oferta_origen()
	{
		return $this->belongsTo(Oferta::class, 'oferta_origen_id');
	}

	/** Las ofertas complementarias de esta. */
	public function ofertas_complementarias()
	{
		return $this->hasMany(Oferta::class, 'oferta_origen_id');
	}
```

### Paso 2.6: tests nuevos

En `tests/Feature/FormacionEsquemaIssue131Test.php`:

**a) Añade tres `use`**, en su sitio por orden alfabético:
```php
use App\Models\LineaOferta;
use App\Models\Oferta;
use Illuminate\Support\Facades\Schema;
```

**b) Añade estos tres tests al final**, antes de la última `}` de la clase:

```php
    public function test_material_y_contrato_docencia_ya_no_existen(): void
    {
        $this->assertFalse(Schema::hasTable('material'));
        $this->assertFalse(Schema::hasTable('contrato_docencia'));
    }

    public function test_una_linea_no_es_por_consumo_salvo_que_se_marque(): void
    {
        $oferta = $this->ofertaPrl();
        $linea = LineaOferta::where('oferta_id', $oferta)->where('detalle', 'Manual')->first();

        $this->assertFalse($linea->por_consumo);
        $this->assertSame('8.00', $linea->precio_unitario);
        $this->assertSame('15.00', $linea->cantidad);

        $linea->update(['por_consumo' => true]);

        $this->assertTrue($linea->fresh()->por_consumo);
    }

    public function test_una_oferta_complementaria_apunta_a_la_original(): void
    {
        $original = $this->ofertaPrl();
        $fila = (array) DB::table('oferta')->find($original);
        unset($fila['id']);
        $fila['numero'] = 16;
        $fila['oferta_origen_id'] = $original;
        $complementaria = DB::table('oferta')->insertGetId($fila);

        $this->assertSame($original, Oferta::find($complementaria)->oferta_origen->id);
        $this->assertSame([$complementaria], Oferta::find($original)->ofertas_complementarias->pluck('id')->all());

        $fila['numero'] = 17;
        $fila['oferta_origen_id'] = 999999;
        $this->expectException(QueryException::class);
        DB::table('oferta')->insert($fila);
    }
```

**Qué comprueba cada uno:**
- **El primero:** que las tablas ya no están.
- **El segundo:** que `por_consumo` es `false` si nadie lo marca, y que los casts nuevos devuelven texto exacto: `'8.00'`, no `8.0`.
- **El tercero:** que la oferta complementaria encuentra a su original y al revés, y que la FK rechaza una oferta original que no existe (999999). La complementaria lleva otro `numero` porque `(numero, version)` es único.

### Paso 2.7: probar con los tests

```powershell
php artisan test --filter=FormacionEsquemaIssue131Test
```
Tienen que salir **7 passed**.

```powershell
php artisan test
```
**Ningún `failed`.** En mi prueba salieron 682 passed y 1 skipped.

### Paso 2.8: probar en MySQL (base de pruebas)

Misma terminal y la misma comprobación con `db:show`. La base de pruebas ya tiene la PR 1 del paso 1.8.

```powershell
php artisan migrate
```
Tienen que salir las dos migraciones nuevas con `DONE`.

En HeidiSQL:
```sql
SHOW TABLES LIKE 'material';
SHOW TABLES LIKE 'contrato_docencia';
SHOW COLUMNS FROM linea_oferta LIKE 'por_consumo';
SHOW COLUMNS FROM oferta LIKE 'oferta_origen_id';
```
Esperado: las dos primeras **vacías**; `por_consumo` es `tinyint(1)` con valor por defecto `0`; `oferta_origen_id` es `bigint unsigned` y admite nulos (`YES`).

Deshaz las dos:
```powershell
php artisan migrate:rollback --step=2
```
Repite las consultas: `material` y `contrato_docencia` **vuelven** y las dos columnas **desaparecen**.

Y rehaz:
```powershell
php artisan migrate
```

**Opcional: comprobar la protección.** Hazlo con las tablas recreadas, es decir, después del `rollback` y antes del último `migrate`. `material` necesita una edición de curso, y una edición necesita un curso. En HeidiSQL, sobre `erp_pruebas_jorge`, ejecuta las tres a la vez:
```sql
INSERT INTO curso_catalogo (familia_profesional_id, nivel_curso_id, nombre, descripcion, horas)
VALUES (99, 0, 'Prueba', 'Prueba', 10);
INSERT INTO curso_edicion (curso_catalogo_id, estado_curso_id, nombre, descripcion, fecha_inicio, fecha_fin, dias, lugar, horas, alumnos)
VALUES (LAST_INSERT_ID(), 1, 'Prueba', 'Prueba', '2026-12-01', '2026-12-02', 2, 'Aula', 10, 5);
INSERT INTO material (curso_edicion_id, descripcion, cantidad, coste)
VALUES (LAST_INSERT_ID(), 'Manual', 5, 8.00);
```
Ahora `php artisan migrate` debe pararse con "La tabla material tiene datos". Limpia y vuelve a migrar:
```sql
DELETE FROM material;
DELETE FROM curso_edicion;
DELETE FROM curso_catalogo;
```
```powershell
php artisan migrate
```

### Paso 2.9: commit, push y PR

```powershell
git add app/Models database/migrations tests/Feature/FormacionEsquemaIssue131Test.php
git status
```

Debe mostrar:
- 2 migraciones nuevas (`new file`);
- `Material.php` y `ContratoDocencia.php` borrados (`deleted`);
- `CursoEdicion.php`, `LineaOferta.php`, `Oferta.php` y el test modificados (`modified`).

Nada más.

```powershell
git commit -m "feat(formacion): ajustes del modelo tras las decisiones del 3-dic (#MMM)"
git push -u origin feature/issue-MMM-formacion-ajustes-modelo
```

PR:
- **Título:** `Formación: ajustes del modelo (casts, recursos en el ERP, por consumo, oferta complementaria)`
- **Descripción:**
  ```markdown
  Closes #MMM

  - LineaOferta: cantidad y precio_unitario con 'decimal:2' (antes float).
  - Migración `retirar_material_y_contrato_docencia`: los recursos se gestionan con el ERP.
    No borra si las tablas tienen datos; down() las recrea con las migraciones originales.
    Se borran los modelos Material y ContratoDocencia y sus relaciones en CursoEdicion.
  - Migración `anadir_por_consumo_y_oferta_origen`: linea_oferta.por_consumo (bool, false)
    y oferta.oferta_origen_id (nullable, FK a oferta).
  - 3 tests nuevos.

  Probado: `php artisan test` en verde; en MySQL, migrate → rollback --step=2 → migrate.
  ```
- **Reviewer:** otra persona del grupo. Avisa a Javier de que ya está.

---

## PR 3: plantilla de servicios por curso

> **SUSTITUIDA el 2026-12-03** por `2026-12-03_jorge_plantilla_minima.md`: la misma tabla con el código mínimo (atajos de Laravel, un modelo, una relación y un test), sin depender de las PR 1 y 2. **Usa esa.** Esta versión queda solo como referencia.

**Empieza cuando la PR 1 esté fusionada:** los tests necesitan los catálogos. La PR 3 no toca nada de la PR 2 (su test va en un fichero nuevo), pero lo más sencillo es hacerlas por orden, una detrás de otra.

### Por qué

Hoy nada dice qué servicios lleva cada curso. Sin eso, el comercial tendría que añadir a mano cada línea de la oferta y acordarse de no dejarse ninguna: el aula informática en Python, las impresoras en Impresión 3D...

La tabla `curso_servicio` es la **plantilla** del curso. Se rellena **una vez**, al dar de alta el curso en el catálogo. Al crear una oferta, la pantalla (etapa 2) copia cada fila de la plantilla a una línea de `linea_oferta`, con la cantidad ya calculada. El comercial solo revisa y pone los precios.

Hay dos niveles:

```
curso_servicio  (la PLANTILLA: una vez por curso, en el catálogo)
      │
      │  al elegir el curso en una oferta, cada fila se COPIA
      ▼
linea_oferta    (la LÍNEA: la de esa oferta; el comercial la puede cambiar)
```

| Columna | Para qué |
|---|---|
| `curso_catalogo_id`, `servicio_id` | Este curso lleva este servicio. Un servicio no puede estar dos veces en el mismo curso (índice único) |
| `obligatorio` | Booleano, **verdadero** por defecto. Si es verdadero, el comercial no puede quitar la línea de la oferta. Si es falso, la puede quitar, pero la revisión le avisa |
| `cantidad_defecto` | Solo para la unidad `ud`, que no tiene fórmula (por ejemplo, 5 impresoras). En las demás unidades va vacía, porque la cantidad se calcula |
| `por_consumo` | Booleano, **falso** por defecto. Es el valor que se copia a `linea_oferta.por_consumo` (la columna de la PR 2). En la línea, el comercial lo puede cambiar |
| `orden` | El orden en que salen las líneas en la oferta |

**Cómo calculará la pantalla la cantidad de cada línea.** No es de esta PR; está aquí para que veas para qué sirve la tabla:

| Unidad del servicio | Cantidad de la línea |
|---|---|
| `hora` | horas de la edición |
| `dia` | días de la edición |
| `alumno` | alumnos |
| `alumno_dia` | alumnos × días |
| `alumno_hora` | alumnos × horas |
| `grupo` | 1 |
| `ud` | `cantidad_defecto`; si está vacía, la escribe el comercial |

**Ejemplo:** Python básico, 15 alumnos, 15 días de 4 h (60 h).

| Línea | Unidad | Cantidad |
|---|---|---|
| Docencia | hora | 60 |
| Aula informática | hora | 60 |
| Equipo informático | alumno | 15 |
| Manual | alumno | 15, por consumo |
| Coffee break | alumno_dia | 225, por consumo y opcional |

Un curso de Impresión 3D tendría su propia plantilla: Aula taller, Impresora 3D (`ud`, 5), Filamento (por alumno, por consumo)... Un curso con otras necesidades **no requiere programar nada**: se dan de alta los servicios que falten y se monta su plantilla.

**¿Por qué con columna `id` y no con una clave primaria de dos columnas,** como `itinerario_curso`? Eloquent no sabe guardar ni borrar un modelo con clave primaria doble: `->update()` buscaría una columna `id` que no existe. La plantilla se editará desde una pantalla, así que lleva `id`. La regla "un servicio, una vez por curso" la garantiza el índice único `uq_curso_servicio`.

### Paso 3.1: issue, aviso y rama

Issue con título `Formación: plantilla de servicios por curso (curso_servicio)`:

```markdown
### Objetivo
Guardar qué servicios lleva normalmente cada curso del catálogo, para que la oferta genere sus
líneas sola (con la cantidad calculada según la unidad) y el comercial no tenga que acordarse de ninguna.

### Responsable
Jorge

### Archivos o módulos afectados
- Migración nueva `create_curso_servicio_table`
- Modelo nuevo CursoServicio; relaciones en CursoCatalogo y Servicio
- tests/Feature/FormacionPlantillaCursoTest.php (nuevo)

### Criterios de aceptación
- [ ] Tabla curso_servicio con obligatorio (por defecto true), cantidad_defecto (admite nulos),
      por_consumo (por defecto false) y orden.
- [ ] Un servicio no se repite en la plantilla del mismo curso.
- [ ] Desde un curso se obtiene su plantilla en orden; desde un servicio, las plantillas que lo usan.
- [ ] Tests en verde (SQLite y MariaDB en el CI).
- [ ] El PR está revisado por otra persona.
```

Apunta el número: aquí aparece como **PPP**. Avisa a Javier: "Voy a añadir la tabla `curso_servicio` (plantilla de servicios de cada curso). Issue #PPP."

Rama, desde `main` actualizado:
```powershell
git switch main
git pull
git switch -c feature/issue-PPP-formacion-plantilla-curso
```

### Paso 3.2: la migración

```powershell
php artisan make:migration create_curso_servicio_table
```

Como el nombre es `create_..._table`, Laravel genera un esqueleto con `Schema::create`. Borra el contenido igualmente y pega:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plantilla de servicios de cada curso del catálogo.
 * Al elegir el curso en una oferta, cada fila se copia a una línea (linea_oferta),
 * con la cantidad calculada según la unidad del servicio. El comercial la puede cambiar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curso_servicio', function (Blueprint $table) {
            $table->comment('Plantilla: servicios que lleva normalmente cada curso del catálogo');

            $table->id()->comment('Clave primaria autoincrementada');
            $table->unsignedBigInteger('curso_catalogo_id')->comment('id del curso del catálogo');
            $table->unsignedBigInteger('servicio_id')->comment('id del servicio');
            $table->boolean('obligatorio')->default(true)->comment('Verdadero si el comercial no puede quitar la línea de la oferta');
            $table->decimal('cantidad_defecto', 10, 2)->nullable()->comment('Cantidad propuesta para la unidad ud. Vacía si la cantidad se calcula con la unidad (hora, dia, alumno...)');
            $table->boolean('por_consumo')->default(false)->comment('Valor que se copia a linea_oferta.por_consumo');
            $table->unsignedSmallInteger('orden')->default(0)->comment('Orden de la línea en la oferta');
            $table->timestamp('created_at')->nullable()->comment('Timestamp de creación');
            $table->timestamp('updated_at')->nullable()->comment('Timestamp de actualización');
            $table->unsignedInteger('persona_id_created')->nullable()->comment('id del creador');
            $table->unsignedInteger('persona_id_updated')->nullable()->comment('id del modificador');

            $table->unique(['curso_catalogo_id', 'servicio_id'], 'uq_curso_servicio');
            $table->index('curso_catalogo_id', 'fk_curso_servicio_curso_catalogo1_idx');
            $table->index('servicio_id', 'fk_curso_servicio_servicio1_idx');

            $table->foreign('curso_catalogo_id', 'fk_curso_servicio_curso_catalogo1')->references('id')->on('curso_catalogo')->onDelete('NO ACTION')->onUpdate('NO ACTION');
            $table->foreign('servicio_id', 'fk_curso_servicio_servicio1')->references('id')->on('servicio')->onDelete('NO ACTION')->onUpdate('NO ACTION');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curso_servicio');
    }
};
```

**Qué hace cada parte:**
- **Tu estilo:** comentario en cada columna, `created_at`/`updated_at`, `persona_id_created`/`persona_id_updated`, y nombres de índice y FK como los de Workbench.
- **`boolean(...)->default(...)`:** en MySQL sale `tinyint(1)`, igual que `servicio.propio`. Gracias al valor por defecto, quien rellene la plantilla solo indica lo que se sale de lo normal: una línea opcional o una línea por consumo.
- **`decimal('cantidad_defecto', 10, 2)`:** el mismo tipo que `linea_oferta.cantidad`, porque se copia allí. Admite nulos porque casi siempre va vacía.
- **`unique(..., 'uq_curso_servicio')`:** el mismo servicio no puede estar dos veces en un curso. El nombre del índice no se repite en ninguna otra tabla. En SQLite (los tests), los nombres de índice valen para toda la base de datos y no solo para su tabla: es lo que pasó con `uq_nombre`.
- **FK con `NO ACTION`,** como todas las tuyas: no se puede borrar un curso ni un servicio que esté en alguna plantilla.

### Paso 3.3: el modelo nuevo

Crea el fichero `app/Models/CursoServicio.php` y pega:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Una fila de la plantilla de un curso: un servicio que el curso lleva normalmente.
 * Al crear una oferta se copia a una línea (linea_oferta), que el comercial puede cambiar.
 */
class CursoServicio extends Model
{
	protected $table = 'curso_servicio';

	protected $casts = [
		'curso_catalogo_id' => 'int',
		'servicio_id' => 'int',
		'obligatorio' => 'bool',
		'cantidad_defecto' => 'decimal:2',
		'por_consumo' => 'bool',
		'orden' => 'int',
		'persona_id_created' => 'int',
		'persona_id_updated' => 'int'
	];

	protected $fillable = [
		'curso_catalogo_id',
		'servicio_id',
		'obligatorio',
		'cantidad_defecto',
		'por_consumo',
		'orden',
		'persona_id_created',
		'persona_id_updated'
	];

	public function curso_catalogo()
	{
		return $this->belongsTo(CursoCatalogo::class);
	}

	public function servicio()
	{
		return $this->belongsTo(Servicio::class);
	}
}
```

Está escrito como lo generaría reliese: tabuladores, `$casts` y `$fillable`. **Si lo generas con reliese, revisa el cast de `cantidad_defecto`:** tiene que ser `'decimal:2'`, nunca `float`. Pasa lo mismo que en el paso 2.3.

### Paso 3.4: las relaciones en los modelos que ya existen

**a) `app/Models/CursoCatalogo.php`:** al final de la clase, antes de la última `}`, añade:
```php
	public function curso_servicios()
	{
		return $this->hasMany(CursoServicio::class);
	}
```

**b) `app/Models/Servicio.php`:** lo mismo, al final de la clase:
```php
	public function curso_servicios()
	{
		return $this->hasMany(CursoServicio::class);
	}
```

Con eso, la pantalla de oferta podrá leer la plantilla de un curso, en orden y con cada servicio y su unidad:
```php
$curso->curso_servicios()->with('servicio.unidad_servicio')->orderBy('orden')->get();
```

### Paso 3.5: los tests

Crea `tests/Feature/FormacionPlantillaCursoTest.php`. Va en un fichero nuevo y no en `FormacionEsquemaIssue131Test.php`: es otra tabla y otra issue, y así no choca con las PR 1 y 2.

```php
<?php

namespace Tests\Feature;

use App\Models\CursoCatalogo;
use App\Models\CursoServicio;
use App\Models\Servicio;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Plantilla de servicios de cada curso del catálogo (tabla curso_servicio).
 */
class FormacionPlantillaCursoTest extends TestCase
{
    use RefreshDatabase;

    private function curso(string $nombre, int $horas): CursoCatalogo
    {
        return CursoCatalogo::create([
            'familia_profesional_id' => 99,
            'nivel_curso_id' => 0,
            'nombre' => $nombre,
            'descripcion' => $nombre,
            'horas' => $horas,
        ]);
    }

    private function servicio(string $nombre, int $unidad): Servicio
    {
        return Servicio::create([
            'unidad_servicio_id' => $unidad,
            'nombre' => $nombre,
            'descripcion' => 'formación',
            'propio' => true,
        ]);
    }

    public function test_un_curso_tiene_su_plantilla_de_servicios_en_orden(): void
    {
        $curso = $this->curso('Python básico', 60);

        // servicio, unidad (1 hora, 3 alumno, 4 alumno_dia), obligatorio, por consumo
        $plantilla = [
            ['Docencia', 1, true, false],
            ['Aula informática', 1, true, false],
            ['Equipo informático', 3, true, false],
            ['Manual', 3, true, true],
            ['Coffee break', 4, false, true],
        ];
        foreach ($plantilla as $posicion => [$nombre, $unidad, $obligatorio, $porConsumo]) {
            CursoServicio::create([
                'curso_catalogo_id' => $curso->id,
                'servicio_id' => $this->servicio($nombre, $unidad)->id,
                'obligatorio' => $obligatorio,
                'por_consumo' => $porConsumo,
                'orden' => $posicion + 1,
            ]);
        }

        $filas = $curso->curso_servicios()->with('servicio.unidad_servicio')->orderBy('orden')->get();

        $this->assertSame(
            ['Docencia', 'Aula informática', 'Equipo informático', 'Manual', 'Coffee break'],
            $filas->pluck('servicio.nombre')->all()
        );
        $this->assertSame(['hora', 'hora', 'alumno', 'alumno', 'alumno_dia'], $filas->pluck('servicio.unidad_servicio.codigo')->all());
        $this->assertSame([false, false, false, true, true], $filas->pluck('por_consumo')->all());
        $this->assertFalse($filas->last()->obligatorio);
        $this->assertNull($filas->first()->cantidad_defecto);
    }

    public function test_la_impresora_lleva_cantidad_por_defecto_y_el_filamento_no(): void
    {
        $curso = $this->curso('Impresión 3D', 50);

        $impresora = CursoServicio::create([
            'curso_catalogo_id' => $curso->id,
            'servicio_id' => $this->servicio('Impresora 3D', 7)->id, // 7 = ud
            'cantidad_defecto' => 5,
            'orden' => 1,
        ])->fresh();
        $filamento = CursoServicio::create([
            'curso_catalogo_id' => $curso->id,
            'servicio_id' => $this->servicio('Filamento', 3)->id, // 3 = alumno
            'por_consumo' => true,
            'orden' => 2,
        ])->fresh();

        $this->assertSame('5.00', $impresora->cantidad_defecto);
        $this->assertNull($filamento->cantidad_defecto);

        // Lo que no se indica toma el valor por defecto de la tabla: obligatoria y no por consumo.
        $this->assertTrue($impresora->obligatorio);
        $this->assertFalse($impresora->por_consumo);
        $this->assertTrue($filamento->por_consumo);
    }

    public function test_un_servicio_no_se_repite_en_la_plantilla_de_un_curso(): void
    {
        $prl = $this->curso('PRL básico', 20);
        $python = $this->curso('Python básico', 60);
        $docencia = $this->servicio('Docencia', 1);

        CursoServicio::create(['curso_catalogo_id' => $prl->id, 'servicio_id' => $docencia->id, 'orden' => 1]);
        CursoServicio::create(['curso_catalogo_id' => $python->id, 'servicio_id' => $docencia->id, 'orden' => 1]);

        // El mismo servicio puede estar en la plantilla de varios cursos...
        $this->assertSame(2, $docencia->curso_servicios()->count());

        // ...pero no dos veces en la del mismo curso.
        $this->expectException(QueryException::class);
        CursoServicio::create(['curso_catalogo_id' => $prl->id, 'servicio_id' => $docencia->id, 'orden' => 2]);
    }
}
```

**Qué comprueba cada uno:**
- **El primero:** la plantilla de Python del ejemplo. Desde el curso se obtienen sus servicios en orden, con su unidad, y `por_consumo` y `obligatorio` salen como `true`/`false`.
- **El segundo:**
  - `cantidad_defecto` se lee como texto exacto (`'5.00'`) y se queda vacía si no se indica;
  - lo que no se indica toma el valor por defecto de la tabla.
  
  `->fresh()` vuelve a leer la fila de la base de datos: sin él, el modelo no ve esos valores por defecto.
- **El tercero:** el índice único. Lo comprobé quitando el `unique` de la migración: este test falla. Así que de verdad lo vigila.

### Paso 3.6: probar con los tests

```powershell
php artisan test --filter=FormacionPlantillaCursoTest
```
Tienen que salir **3 passed**.

```powershell
php artisan test
```
**Ningún `failed`.** En mi prueba, con las tres PR, salieron 685 passed y 1 skipped.

### Paso 3.7: probar en MySQL (base de pruebas)

Misma terminal del apartado B y la misma comprobación con `db:show`.

```powershell
php artisan migrate
```
Tiene que salir `create_curso_servicio_table ... DONE`.

En HeidiSQL, sobre `erp_pruebas_jorge`, mira la tabla:
```sql
SHOW COLUMNS FROM curso_servicio;
```
Esperado:
- `obligatorio` y `por_consumo` son `tinyint(1)`, con valor por defecto `1` y `0`;
- `cantidad_defecto` es `decimal(10,2)` y admite nulos (`YES`);
- `orden` es `smallint unsigned`, con valor por defecto `0`.

Ahora **monta la plantilla de Python del ejemplo.** Así verás cómo queda, y es la forma de rellenar plantillas hasta que haya una pantalla de catálogo. Ejecuta todo a la vez (F9):
```sql
INSERT INTO curso_catalogo (familia_profesional_id, nivel_curso_id, nombre, descripcion, horas)
VALUES (12, 0, 'Python básico', 'Prueba de plantilla', 60);
SET @python = LAST_INSERT_ID();

INSERT INTO servicio (unidad_servicio_id, nombre, descripcion, propio) VALUES
(1, 'Docencia', 'Prueba', 1),
(1, 'Aula informática', 'Prueba', 1),
(3, 'Equipo informático', 'Prueba', 1),
(3, 'Manual', 'Prueba', 1),
(4, 'Coffee break', 'Prueba', 1);

INSERT INTO curso_servicio (curso_catalogo_id, servicio_id, obligatorio, por_consumo, orden) VALUES
(@python, (SELECT id FROM servicio WHERE nombre = 'Docencia'), 1, 0, 1),
(@python, (SELECT id FROM servicio WHERE nombre = 'Aula informática'), 1, 0, 2),
(@python, (SELECT id FROM servicio WHERE nombre = 'Equipo informático'), 1, 0, 3),
(@python, (SELECT id FROM servicio WHERE nombre = 'Manual'), 1, 1, 4),
(@python, (SELECT id FROM servicio WHERE nombre = 'Coffee break'), 0, 1, 5);

SELECT cs.orden, s.nombre AS servicio, u.codigo AS unidad,
       cs.obligatorio, cs.cantidad_defecto, cs.por_consumo
FROM curso_servicio cs
JOIN curso_catalogo c ON c.id = cs.curso_catalogo_id
JOIN servicio s ON s.id = cs.servicio_id
JOIN unidad_servicio u ON u.id = s.unidad_servicio_id
WHERE c.nombre = 'Python básico'
ORDER BY cs.orden;
```

Esperado:

| orden | servicio | unidad | obligatorio | cantidad_defecto | por_consumo |
|---|---|---|---|---|---|
| 1 | Docencia | hora | 1 | NULL | 0 |
| 2 | Aula informática | hora | 1 | NULL | 0 |
| 3 | Equipo informático | alumno | 1 | NULL | 0 |
| 4 | Manual | alumno | 1 | NULL | 1 |
| 5 | Coffee break | alumno_dia | 0 | NULL | 1 |

**Comprueba el índice único:** intenta meter otra vez la docencia en Python.
```sql
INSERT INTO curso_servicio (curso_catalogo_id, servicio_id, orden)
VALUES ((SELECT id FROM curso_catalogo WHERE nombre = 'Python básico'),
        (SELECT id FROM servicio WHERE nombre = 'Docencia'), 9);
```
Tiene que dar error: `Duplicate entry '…' for key 'curso_servicio.uq_curso_servicio'`.

**Limpia los datos de prueba:**
```sql
DELETE FROM curso_servicio;
DELETE FROM servicio;
DELETE FROM curso_catalogo;
```

Deshaz y rehaz la migración:
```powershell
php artisan migrate:rollback --step=1
```
`SHOW TABLES LIKE 'curso_servicio';` tiene que salir **vacío**.
```powershell
php artisan migrate
```
Y la tabla **vuelve**.

### Paso 3.8: commit, push y PR

```powershell
git add app/Models database/migrations tests/Feature/FormacionPlantillaCursoTest.php
git status
```

Debe mostrar:
- 3 ficheros nuevos (`new file`): la migración, `CursoServicio.php` y el test;
- `CursoCatalogo.php` y `Servicio.php` modificados (`modified`).

Nada más.

```powershell
git commit -m "feat(formacion): plantilla de servicios por curso (#PPP)"
git push -u origin feature/issue-PPP-formacion-plantilla-curso
```

PR:
- **Título:** `Formación: plantilla de servicios por curso`
- **Descripción:**
  ```markdown
  Closes #PPP

  - Tabla nueva `curso_servicio`: los servicios que lleva normalmente cada curso del catálogo.
    Columnas: obligatorio (true), cantidad_defecto (solo unidad ud; admite nulos),
    por_consumo (false; se copia a linea_oferta.por_consumo) y orden.
    Índice único (curso_catalogo_id, servicio_id).
  - Modelo CursoServicio; relaciones curso_servicios() en CursoCatalogo y Servicio.
  - 3 tests nuevos en FormacionPlantillaCursoTest.

  Probado: `php artisan test` en verde; en MySQL, migrate → rollback --step=1 → migrate,
  y la plantilla de ejemplo con el índice único rechazando un duplicado.
  ```
- **Reviewer:** otra persona del grupo.

---

## Después de fusionar: tu base de datos de trabajo

Cuando las tres PR estén en `main`, en una terminal **nueva** (sin las variables del apartado B):

```powershell
git switch main
git pull
php artisan migrate
```

- **Si alguna vez ejecutaste el seeder antiguo,** tendrás el tipo de IVA del 5 % (id 5), porque la migración no lo borra. Quítalo en HeidiSQL: `DELETE FROM tipo_iva WHERE id = 5;`
- **Si la migración se para con "La tabla material tiene datos"** (o `contrato_docencia`), mira qué hay con `SELECT * FROM material;`. Si son pruebas, bórralas (`DELETE FROM material;`) y repite `php artisan migrate`. Si son datos reales, no borres nada y avísanos.

## Si algo falla

| Mensaje | Qué pasa | Qué hacer |
|---|---|---|
| `Antes de eliminar Formación, exporta MariaDB y define ERP_RETIRAR_FORMACION=CONFIRMO_BORRADO` | Estás migrando una base nueva sin la variable del apartado B | Solo en la base de pruebas: `$env:ERP_RETIRAR_FORMACION = 'CONFIRMO_BORRADO'` y repite |
| `Class "Database\Seeders\FormacionInicialSeeder" not found` | Queda un `use` o el `setUp()` en el test | Repite el paso 1.6 a) y c) |
| `Cannot delete or update a parent row` al hacer `migrate:rollback` de los catálogos | Hay cursos u ofertas que usan los catálogos | Es lo esperado: protege los datos. Gracias a la transacción no se ha borrado nada |
| `La tabla material tiene datos` | Hay filas en `material` o `contrato_docencia` | Mira el apartado anterior |
| `db:show` no muestra `erp_pruebas_jorge` | La configuración está en caché o la variable no se ha puesto | `php artisan config:clear` y repite el apartado B |
| Conflicto en el test al hacer `git pull` | Has empezado la PR 2 antes de fusionar la PR 1 | Pregunta antes de resolverlo |
| `Duplicate entry '…' for key 'curso_servicio.uq_curso_servicio'` | Ese servicio ya está en la plantilla de ese curso | Es lo esperado: un servicio va una sola vez por curso. Si hace falta más cantidad, se cambia en la línea de la oferta |
| `Cannot delete or update a parent row` al borrar un curso o un servicio | Está en alguna plantilla (`curso_servicio`) | Quítalo antes de la plantilla y vuelve a borrar |

## Y después

Lo siguiente está en `2026-12-03_para_jorge.md`, etapa 2: adaptar `tipo_iva` cuando se acuerde el contrato fiscal con Javier y Rodrigo, y la pantalla de oferta para el comercial. **La pantalla de oferta usará la plantilla de la PR 3:** al elegir el curso, crea una línea por cada fila, con la cantidad según la tabla de unidades de la PR 3 y `por_consumo` copiado. Si el comercial cambia alumnos, días u horas, recalcula las cantidades que no haya tocado a mano. Y no le deja quitar una línea obligatoria.

Hará falta también una pantalla de catálogo para mantener cursos, servicios y plantillas. Hasta entonces se rellenan con SQL, como en el paso 3.7.

**En el futuro, `servicio` tendrá dos columnas más,** en una migración nueva:
- **`precio_referencia`:** el precio de venta de referencia, nunca un coste. Es `decimal`, nunca `float`.
- **`iva_defecto`:** el tipo de IVA por defecto, que apunta a `tipo_iva`. Esta va cuando se acuerde el contrato fiscal.

Al generar las líneas desde la plantilla, los dos valores se copian a la línea, y el comercial los puede cambiar. **No lo hagas todavía.**

Opcional, si te sobra tiempo: constantes para los ids de los estados (`EstadoOferta::BORRADOR = 1`, etc.) para que el código no tenga números sueltos.

¡Ánimo!
