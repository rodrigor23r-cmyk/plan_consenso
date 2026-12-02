# Informe: qué hace cada test de `FormacionEsquemaTest.php`

Este informe explica el fichero `FormacionEsquemaTest.php` para quien viene de **Java y Spring**. Primero traduce las piezas de Laravel a sus equivalentes en Spring; después explica cada test, línea a línea cuando hace falta.

---

## 1. Diccionario Spring → Laravel

| En Java / Spring | En PHP / Laravel | Comentario |
|---|---|---|
| Maven / Gradle (`pom.xml`) | **Composer** (`composer.json`) | Gestor de dependencias |
| `~/.m2` o las dependencias descargadas | carpeta **`vendor/`** | No se sube al repositorio |
| JUnit 5 | **PHPUnit** | Framework de tests |
| `mvn test` | **`php artisan test`** | Ejecuta los tests |
| `@SpringBootTest` | `extends Tests\TestCase` | Arranca la aplicación para el test |
| `@Test` | método cuyo nombre empieza por **`test_`** | PHPUnit lo detecta por el nombre |
| `@BeforeEach` | **`setUp()`** | Se ejecuta antes de cada test |
| `assertEquals(a, b)` | **`assertSame(a, b)`** | `assertSame` es más estricto: compara también el tipo (`5` ≠ `"5"`) |
| `assertThrows(X.class, () -> …)` | **`expectException(X::class)`** y, a continuación, el código que debe fallar | Ver test 4 |
| Flyway / Liquibase (`V1__crear_tabla.sql`) | **Migraciones** (`database/migrations/…php`) | Crean y modifican las tablas, en orden de fecha |
| `data.sql` o un `CommandLineRunner` que carga datos fijos | **Seeder** (`database/seeders/…php`) | Carga los datos de catálogo: estados, tipos de IVA… |
| H2 en memoria para tests | **SQLite en memoria** | Lo configura `phpunit.xml` del ERP |
| `@Transactional` en el test + esquema recreado | **`use RefreshDatabase;`** | Base de datos limpia en cada test |
| `JdbcTemplate` | **`DB::table('x')`** | SQL sin entidades |
| Entidad JPA (`@Entity`) | **Modelo Eloquent** | Todavía no se usan en este test |
| `DataIntegrityViolationException` | **`QueryException`** | Error de la base de datos (UNIQUE, FK…) |
| `BigDecimal` o `long` en céntimos | **`App\Support\Dinero`** (enteros en céntimos) | Nunca `float` para el dinero |

### Mini chuleta de sintaxis PHP

| PHP | Java |
|---|---|
| `$total = 0;` | `int total = 0;` (en PHP las variables llevan `$` y no se declara el tipo) |
| `$obj->metodo()` | `obj.metodo()` |
| `Clase::metodo()` | `Clase.metodo()` (método estático) |
| `['nombre' => 'Ana', 'id' => 1]` | `Map.of("nombre", "Ana", "id", 1)`: un array con claves es un mapa |
| `[1, 2, 3]` | `List.of(1, 2, 3)` |
| `foreach ($lista as $x) { … }` | `for (var x : lista) { … }` |
| `foreach ($filas as [$a, $b]) { … }` | recorre una lista de listas y saca los dos primeros valores en `$a` y `$b` |
| `fn ($x) => $x * 2` | `x -> x * 2` |
| `(int) $valor` | `(int) valor` (conversión de tipo) |
| `private function ofertaPrl(): int` | `private int ofertaPrl()` |
| `: void` | `void` (el tipo de retorno va detrás) |
| `null` | `null` |
| `'texto '.$var` | `"texto " + var` (el punto concatena) |
| `uniqid()` | algo como `UUID.randomUUID()` en corto |

---

## 2. Estructura del fichero

```php
class FormacionEsquemaTest extends TestCase   // ≈ @SpringBootTest class FormacionEsquemaTest
{
    use RefreshDatabase;                       // ≈ BD nueva en cada test

    protected function setUp(): void           // ≈ @BeforeEach
    {
        parent::setUp();                       // ≈ super.setUp(): arranca Laravel
        $this->seed(FormacionInicialSeeder::class);   // carga los catálogos de Jorge
    }

    private function ofertaPrl(): int { … }    // método auxiliar: prepara datos

    public function test_…(): void { … }       // cada test_… es un @Test
}
```

### Qué pasa antes de cada test

1. **`RefreshDatabase`** crea una base de datos SQLite **en memoria**, vacía, y ejecuta **todas las migraciones**: las del ERP y las de formación. Es como si Flyway levantara el esquema en un H2 nuevo.
2. **`setUp()`** ejecuta el **seeder** de Jorge, que rellena las tablas de catálogo:
   - estados de la oferta, del curso y de la matrícula;
   - tipos de IVA y unidades;
   - familias profesionales y niveles.
3. Se ejecuta el test.
4. Al terminar, todo se descarta. Ningún test ve los datos de otro.

---

## 3. El método auxiliar `ofertaPrl()`

No es un test: es un **método de apoyo** que monta un escenario completo y devuelve el **id de la oferta** creada. Equivale a un método `crearOfertaDeEjemplo()` que en Java llamarías desde varios tests. El ERP no usa *factories* (el equivalente a builders o a Object Mother), así que los datos se insertan con `DB::table(...)` (≈ `JdbcTemplate.update`).

Crea, en este orden (respetando las claves foráneas):

| # | Tabla | Qué inserta | Por qué |
|---|---|---|---|
| 1 | `empresas` (ERP) | el cliente y la consultora (el proveedor) | `oferta` tiene FK a las dos |
| 2 | `personas` (ERP) | una persona | `usuarios` la necesita |
| 3 | `usuarios` (ERP) | el usuario que crea la oferta | `oferta.usuarios_id` |
| 4 | `curso_catalogo` | el curso "PRL básico", 20 h | lo que se vende |
| 5 | `curso_edicion` | una edición del 1 al 3 de diciembre | las líneas van por edición |
| 6 | `oferta` | la oferta nº 15, versión 1, en **BORRADOR**, **sin propuesta ni encargo** (`null`) | así es una oferta antes de enviarla al ERP |
| 7 | `servicio` + `linea_oferta` | 4 servicios y 4 líneas, una por servicio | el presupuesto de ejemplo |

Las 4 líneas son el **ejemplo PRL** que usamos desde el principio:

| Línea | Cantidad | Precio | Importe |
|---|---|---|---|
| Docencia | 20 horas | 50,00 | 1.000,00 |
| Aula | 20 horas | 9,00 | 180,00 |
| Manual | 15 alumnos | 8,00 | 120,00 |
| Coffee break | 45 alumno-día | 4,00 | 180,00 |
| **Total** | | | **1.480,00** |

`insertGetId(...)` inserta una fila y **devuelve su id autogenerado**, como `KeyHolder` en `JdbcTemplate` o el `save()` de JPA. Así cada fila puede usar el id de la anterior.

---

## 4. Los cinco tests, uno a uno

### Test 1: `test_el_seeder_carga_los_catalogos`

**Qué comprueba:** que, después de ejecutar el seeder (en `setUp`), las tablas de catálogo tienen los datos esperados.

```php
$this->assertSame(5, DB::table('estado_oferta')->count());
$this->assertSame(21, (int) DB::table('tipo_iva')->where('nombre', 'general')->value('porcentaje_iva'));
```

- **Primera línea:** hay **5 estados de oferta** (BORRADOR, ENVIADO, ACEPTADO, RECHAZADO, SUSTITUIDO). En SQL: `SELECT COUNT(*) FROM estado_oferta` → 5.
- **Segunda línea:** el IVA "general" es **21**. `value('porcentaje_iva')` devuelve una sola columna de la primera fila, como `queryForObject`. El `(int)` convierte el resultado a entero, porque según la base de datos puede llegar como texto (`"21"`), y `assertSame` distingue `21` de `"21"`.

**Equivalente en Java:**

```java
assertEquals(5, jdbc.queryForObject("SELECT COUNT(*) FROM estado_oferta", Integer.class));
```

**Resultado:** ✅ pasa, con las migraciones actuales y con los arreglos.

---

### Test 2: `test_el_seeder_se_puede_repetir_con_datos`

**Qué comprueba:** que el seeder se puede volver a ejecutar **cuando ya hay datos** que dependen de los catálogos (ofertas, ediciones…). Esto pasa en la vida real: al desplegar se vuelve a lanzar el seeder para añadir un estado nuevo, por ejemplo.

```php
$this->ofertaPrl();                         // 1. crea una oferta que usa estado_oferta, estado_curso…
$this->seed(FormacionInicialSeeder::class); // 2. vuelve a ejecutar el seeder
$this->assertSame(5, DB::table('estado_oferta')->count()); // 3. siguen siendo 5, sin duplicados
```

**Por qué falla con el seeder actual:**
1. El seeder **borra** las tablas de catálogo (`delete()`) y las vuelve a llenar.
2. Al borrar `estado_curso`, la base de datos protesta, porque hay una edición que apunta a ese estado (violación de FK). Es como un `DELETE` de un padre con hijos en JPA.
3. El seeder captura el error y hace **`dd($e)`** ("dump and die"): lo imprime y **termina el proceso PHP**. Es el equivalente a `System.exit()` en medio de un test: **se para toda la batería de tests**, no solo este.

**Arreglo:** usar `upsert` (≈ `INSERT … ON DUPLICATE KEY UPDATE`, o el `merge` de JPA): inserta lo que falta y actualiza lo que existe, sin borrar nada. Y quitar el `try/catch` con `dd`.

**Resultado:** 💥 con el seeder actual, detiene toda la ejecución. ✅ pasa con `upsert`.

---

### Test 3: `test_una_oferta_en_borrador_no_tiene_propuesta_ni_encargo_y_suma_el_ejemplo`

**Qué comprueba:**
1. que una oferta recién creada (en borrador) puede existir **sin propuesta ni encargo del ERP**, porque esos solo existen después de enviarla y presentarla;
2. que las líneas vigentes suman **1.480,00**.

```php
$oferta = $this->ofertaPrl();

$total = 0;
foreach (DB::table('linea_oferta')->where('oferta_id', $oferta)->where('vigente', 1)->get() as $linea) {
    $total += Dinero::multiplicar(Dinero::aCentimos($linea->precio_unitario), $linea->cantidad);
}

$this->assertNull(DB::table('oferta')->where('id', $oferta)->value('propuestas_id'));
$this->assertSame('1480.00', Dinero::aDecimal($total));
```

- **El `foreach`** recorre las líneas vigentes de la oferta, como `SELECT * FROM linea_oferta WHERE oferta_id = ? AND vigente = 1`.
- **Por cada línea:**
  - `Dinero::aCentimos("50.00")` → `5000`, un entero en céntimos;
  - `Dinero::multiplicar(5000, 20)` → `100000` céntimos, es decir, 1.000,00 €;
  - se va sumando en `$total`, que es un **entero**.
- **`Dinero::aDecimal(148000)`** → `"1480.00"`, texto con 2 decimales.

**¿Por qué tanta vuelta?** Porque el dinero **nunca** se maneja con `float`/`double`: `0.1 + 0.2` da `0.30000000000000004`. En Java usaríais `BigDecimal` o `long` en céntimos. `App\Support\Dinero` es la clase del ERP que hace eso; ya existe y tiene sus propios tests.

- **`assertNull(...propuestas_id)`:** la oferta en borrador tiene `propuestas_id = NULL`. Comprueba que la columna lo admite, que es lo que se pidió a Jorge.

**Resultado:** ✅ pasa, con las migraciones actuales y con los arreglos.

---

### Test 4: `test_un_alumno_no_se_matricula_dos_veces_en_la_misma_edicion`

**Qué comprueba:** que la base de datos **impide** matricular a la misma alumna dos veces en la misma edición.

```php
$this->ofertaPrl();
$edicion = DB::table('curso_edicion')->value('id');      // el id de la edición creada
$alumno = DB::table('alumno')->insertGetId([...]);       // una alumna: Ana Pérez
$matricula = ['alumno_id' => $alumno, 'curso_edicion_id' => $edicion, ...];
DB::table('matriculacion')->insert($matricula);          // 1ª matrícula: debe entrar

$this->expectException(QueryException::class);           // "a partir de aquí espero un error"
DB::table('matriculacion')->insert($matricula);          // 2ª matrícula igual: debe fallar
```

**Cómo funciona `expectException`:** en JUnit 5 escribiríais

```java
assertThrows(DataIntegrityViolationException.class, () -> jdbc.update(...));
```

En PHPUnit primero se **anuncia** la excepción esperada y luego se ejecuta el código. Si la segunda inserción **no** lanza `QueryException`, el test falla con: *"Failed asserting that exception of type QueryException is thrown"*.

**Por qué falla con la migración actual:** la restricción UNIQUE es `(id, alumno_id)`. Como `id` es la clave primaria y ya es única por sí sola, la pareja siempre es distinta y la restricción **no impide nada**. Tiene que ser `(alumno_id, curso_edicion_id)`: la misma alumna en la misma edición, una sola vez. En JPA sería:

```java
@Table(uniqueConstraints = @UniqueConstraint(columnNames = {"alumno_id", "curso_edicion_id"}))
```

**Resultado:** ❌ falla con la migración actual (el test **detecta el error**). ✅ pasa con el arreglo.

---

### Test 5: `test_una_linea_admite_cantidades_con_decimales`

**Qué comprueba:** que una línea puede tener una cantidad con decimales, por ejemplo **7,5 horas** de tutoría.

```php
$oferta = $this->ofertaPrl();
$linea = (array) DB::table('linea_oferta')->where('oferta_id', $oferta)->first();  // copia una línea existente
unset($linea['id']);                                    // le quita el id para insertar una nueva
$linea['cantidad'] = '7.50';                            // cambia la cantidad
$id = DB::table('linea_oferta')->insertGetId($linea);   // la inserta

$this->assertSame(750, Dinero::aCentimos(DB::table('linea_oferta')->where('id', $id)->value('cantidad')));
```

- **`first()`** devuelve la primera fila como objeto. **`(array)`** la convierte en mapa (`Map<String,Object>`) para poder modificarla.
- **`unset($linea['id'])`** equivale a `map.remove("id")`: así la base de datos genera un id nuevo.
- **La comprobación:** se lee la cantidad guardada y se pasa a "céntimos" (7,50 → 750). Si se guardó 8, daría 800 y el test fallaría.

**⚠️ Este test engaña en SQLite.**
- **En MySQL** (el entorno real), una columna `INT` **redondea 7,5 a 8 sin avisar**.
- **En SQLite** (el de los tests), los tipos son orientativos: guarda 7,5 tal cual aunque la columna sea `INT`.

Por eso **el test pasa aunque la migración esté mal**. Es como probar con H2 algo que solo falla en MySQL. Este caso se detecta con el script `prueba_migraciones_jorge.sql`, ejecutado en MySQL.

**Arreglo en la migración:** `decimal('cantidad', 10, 2)` en vez de `integer('cantidad')`.

**Resultado:** ✅ pasa siempre en SQLite. En MySQL, solo es correcto con el arreglo.

---

## 5. Resumen

| # | Test | Qué protege | Migraciones actuales | Con los arreglos |
|---|---|---|---|---|
| 1 | Seeder carga catálogos | que existen los datos fijos | ✅ | ✅ |
| 2 | Seeder repetible | que se pueda volver a desplegar | 💥 para todo | ✅ |
| 3 | Borrador y total 1.480,00 | oferta sin ERP + cálculo del dinero | ✅ | ✅ |
| 4 | Matrícula única | no duplicar alumnos en una edición | ❌ | ✅ |
| 5 | Cantidad con decimales | no perder horas al guardar | ✅ (engaña) | ✅ |

---

## 6. Cómo ejecutarlo

1. Copiar `FormacionEsquemaTest.php` en `tests/Feature/` del ERP.
2. Desde la raíz del ERP:

   ```bash
   php artisan test --filter=Formacion   # solo estos tests (≈ mvn test -Dtest=Formacion*)
   php artisan test                      # todos los del ERP, antes de abrir el PR
   ```

No hace falta configurar la base de datos: `phpunit.xml` (≈ `application-test.properties`) ya fija SQLite en memoria.

## 7. Limitaciones a tener en cuenta

- **SQLite ≠ MySQL** (igual que H2 ≠ MySQL). SQLite no comprueba:
  - la **longitud** de los `VARCHAR`: un nombre de 100 caracteres en un `VARCHAR(45)` entra sin error;
  - los **tipos numéricos**: 7,5 en un `INT` se guarda tal cual.

  Esos casos se prueban con `prueba_migraciones_jorge.sql` en un MySQL de pruebas, nunca en la base de datos de trabajo.
- **Todavía no se prueban los modelos** (las "entidades"), porque aún no existen. Cuando estén, conviene añadir tests de relaciones, como en JPA:
  - `$oferta->lineaOfertas` tiene 4 elementos;
  - `$oferta->cliente` es una `Empresa`.
