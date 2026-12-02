# Revisión de las migraciones de formación (2026-11-26)

Hola, Jorge. He probado tus 18 migraciones y `FormacionInicialSeeder.php` sobre una copia del ERP (la rama `main` actual), con una base de datos de pruebas. Vas muy bien encaminado. Hay **un fallo que rompe todos los tests del ERP**, y conviene arreglarlo antes de subir nada. Te dejo los pasos en orden.

## Lo que ya funciona

- **Migraciones:** se aplican, se deshacen (`migrate:rollback`) y se vuelven a aplicar sin errores encima de las del ERP.
- **Seeder:** funciona en una base de datos vacía, y puede ejecutarse dos veces seguidas.
- **Cambios que ya están bien:**
  - `oferta.propuestas_id` admite NULL y tiene FK a `propuestas`;
  - `alumno` tiene `nif` y `email`, y la empresa ya es opcional;
  - han desaparecido las tildes de los nombres de columna.
- **El presupuesto de ejemplo** (PRL) da el total correcto: 1.480,00.

## Paso 1. Arreglar antes de subir nada (lo urgente)

Una vez que las migraciones entran en el repositorio común, ya no se pueden editar: cada corrección necesita otra migración con `ALTER`. Por eso estos arreglos son baratos ahora y caros después.

| # | Problema | Qué pasa en la prueba | Arreglo |
|---|---|---|---|
| 1 | El índice `uq_nombre` está repetido en `unidad_servicio` y `tipo_iva` | **Fallan los tests del ERP.** Usan SQLite, y en SQLite el nombre de un índice no se puede repetir en toda la base de datos. Cambiando ese nombre pasan los 487 tests | `uq_tipo_iva_nombre`, `uq_unidad_servicio_nombre` |
| 2 | El UNIQUE de `matriculacion` es `(id, alumno_id)`, y como `id` ya es único no restringe nada | La misma alumna se matricula dos veces en la misma edición | `unique(['alumno_id', 'curso_edicion_id'])` |
| 3 | `fecha_pago` y `fecha_entrega` ahora son NOT NULL (en la versión 04 admitían NULL) | No se puede matricular a nadie sin haber pagado ni prever un material antes de entregarlo | `->nullable()` |
| 4 | `linea_oferta.cantidad` es INT | **Guarda 7,5 horas como 8 sin avisar** | `decimal('cantidad', 10, 2)` |
| 5 | `oferta.numero` es UNIQUE por sí solo | Si cada versión es una fila nueva, la versión 2 falla (ERROR 1062) | `unique(['numero', 'version'])`, o decidir que la versión se actualiza en la misma fila |
| 6 | Longitudes cortas | Un nombre de curso de más de 45 caracteres o un email de 50 fallan | `nombre` a 90 y `email` a 255 (como en el ERP) |

## Paso 2. Que el seeder se pueda repetir

Ahora el seeder borra las tablas y las vuelve a llenar. En cuanto haya ediciones u ofertas, el borrado falla por las claves foráneas (ERROR 1451), y el `dd($e)` lo esconde. Se arregla con `upsert` y quitando el `try/catch`:

```php
DB::table('estado_oferta')->upsert(
    [['id' => 1, 'nombre' => 'BORRADOR'], /* ... */],
    ['id'], ['nombre']
);
```

## Paso 3. Subirlo al ERP siguiendo sus normas

- issue + rama `feature/formacion-modelo` + PR con revisor;
- avisar a Javier, porque son migraciones nuevas;
- **antes del PR, ejecutar `php artisan test`**: así se descubre el error del paso 1;
- de paso, conviene cambiar la fecha de los ficheros a la del PR (ahora quedan antes de `2026_11_26_100000` del ERP). Funciona igual, pero el historial se lee mejor.

## Paso 4. Modelos con reliese, con mucho cuidado

1. **Sin limitarlo, machaca el ERP.** Por defecto escribe en `app/Models` y **sobrescribe** los ficheros. Si se ejecuta sobre toda la base de datos, reemplaza los 46 modelos del ERP (`Empresa`, `Persona`, `Propuesta`…). Hay que limitarlo a las tablas de formación: con la opción `only` de `config/models.php` o con `--table=` tabla a tabla. Y hacer commit antes, para revisar el diff.
2. **No sabemos si funciona con Laravel 13.** Su última versión (v1.4.0, de marzo de 2025) no lo declara. Si falla, 18 modelos a mano son poco trabajo.
3. **Instálalo como dependencia de desarrollo** (`composer require --dev reliese/laravel`) y avisa en el PR: cambia el `composer.json` del ERP y añade `doctrine/dbal`.

## Paso 5. Un test del presupuesto de ejemplo

Una prueba de PHPUnit que cree la oferta PRL de ejemplo y compruebe el total de 1.480,00. Te servirá para todo lo que venga después: el servicio que construye el documento para el ERP y la llamada a `registrarPresupuesto`.

## Para más adelante (no bloquea)

- **Las FK en plural** (`propuestas_id`, `usuarios_id`…): en Eloquent tendrás que indicar la clave a mano en cada relación. El ERP usa el singular (`propuesta_id`).
- **`persona_id_created` y `persona_id_updated`** son INT y no tienen FK. `usuarios.id` y `personas.id` son BIGINT.
- **El comentario de `propuestas_id`** está copiado del de `encargos_id`.
- **Los datos personales del alumno** (NIF, email, dirección) van en claro, y el ERP ya cifra los de `personas` desde el 25 de noviembre (`App\Support\DatosPersonales`). Conviene seguir el mismo criterio.

## El test de ejemplo

Te adjunto también `FormacionEsquemaTest.php`, con cinco tests para tu primera issue.

**Dónde va:** en `tests/Feature/` del ERP.

**Cómo se ejecuta:** con `php artisan test --filter=Formacion`. Funciona tal cual, porque los tests del ERP usan SQLite en memoria y aplican todas las migraciones.

**Qué vas a ver con tus migraciones actuales:**
- falla el test de la matrícula duplicada;
- el `dd($e)` del seeder **detiene todos los tests**, no solo el suyo.

**Con los arreglos de los pasos 1 y 2,** pasan los cinco.

**Ojo: SQLite no es MySQL.** No comprueba la longitud de los VARCHAR, y en una columna INT guarda 7,5 tal cual. Por eso el test de la cantidad pasa aunque la columna siga siendo INT. Esos casos los comprueba el script SQL de abajo, en MySQL.

## El script de pruebas

Te adjunto `prueba_migraciones_jorge.sql`, el script con el que he hecho las pruebas.

**Cómo se usa:**
1. Prepara una base de datos de pruebas, **nunca la de trabajo**.
2. Ejecuta `php artisan migrate` (las del ERP y las tuyas).
3. Ejecuta el seeder.
4. Carga el script con `mysql --force --default-character-set=utf8mb4`.

**Qué esperar:** cada bloque escribe un título con el número de la prueba. Los errores que salen (1062, 1364, 1406) son los problemas de la tabla del paso 1. Cuando los arregles, deberían desaparecer. Hay dos casos que no dan error pero tienen que cambiar:
- **prueba 5:** la cantidad 7,5 debería quedar guardada como 7,50, no como 8;
- **prueba 7:** la consulta final debería mostrar 1 matrícula, no 2, y la segunda inserción debería dar error.
