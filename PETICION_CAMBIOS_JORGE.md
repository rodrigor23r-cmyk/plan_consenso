# Petición de cambios en el modelo de datos de formación

> **Para:** Jorge
> **Sobre:** `Jorge_modelo.sql` (exportado de MySQL Workbench el 2026-11-19)
> **Fecha:** 2026-11-19

Hola, Jorge. He revisado tu modelo para ver si con él podemos mandar los presupuestos de formación al ERP general. **La respuesta es que sí, con pocos cambios.**

Te pido **3 arreglos** para que el script cargue y **4 cambios** para poder mandar los presupuestos. Todo respeta tu forma de trabajar:
- los precios se siguen escribiendo **a mano en cada línea**, como ya hace tu `linea_presupuesto`;
- no cambia la estructura de curso, módulo y matrícula.

Lo demás que se puede mejorar lo dejamos para cuando el módulo esté integrado en el ERP general (lo apunto al final, para que lo tengas en cuenta).

**Tú solo cambias el modelo.** El código que lee tus tablas y llama al ERP lo programo yo.

---

## Resumen

| # | Cambio | Tabla | Para qué |
|---|---|---|---|
| A1 | Exportar sin `VISIBLE` | Todas | Que el script cargue en MariaDB (XAMPP) |
| A2 | Quitar `ascii` y ampliar `nombre` y `descripcion` | `curso` | Que acepte tildes y nombres reales |
| A3 | Añadir `AUTO_INCREMENT` | `presupuesto`, `alumno`, `material`, `matriculacion` | Que se puedan insertar filas sin inventar el id |
| B1 | Tabla de tipos de IVA + IVA en cada línea | `tipo_iva` (nueva), `linea_presupuesto` | El ERP exige el IVA de cada línea |
| B2 | Unidad de medida del servicio | `servicio` | El ERP exige la unidad de cada línea |
| B3 | Enlace del cliente con el ERP | `cliente` | El ERP identifica al cliente por su propio id |
| B4 | Referencia del ERP y versión | `presupuesto` | Poder anular, reenviar y reconocer las respuestas del ERP |

Además, en el apartado C te propongo las **filas iniciales** de dos tablas de estados. Son datos, no cambios de estructura.

---

## Por qué hacen falta estos cambios

El ERP general (presupuestos, facturas y cobros de toda la consultora) lo lleva otro desarrollador. Para que formación le mande un presupuesto, acordamos un **contrato**: un objeto PHP llamado `Documento` con unos datos fijos (está en `contrato_servicio_general.php`).

Un presupuesto de ejemplo, tal como lo recibiría el ERP:

**Presupuesto 15** · Cliente: Cliente Demo Uno SL · Curso: Prevención de riesgos laborales (20 h, 15 alumnos)

| Agrupación | Concepto | Unidad | Cantidad | Precio | Importe | IVA |
|---|---|---|---|---|---|---|
| Prevención de riesgos laborales | Docencia PRL | hora | 20 | 50,00 | 1.000,00 | Exento (0 %) |
| Prevención de riesgos laborales | Aula | hora | 20 | 9,00 | 180,00 | Exento (0 %) |
| Prevención de riesgos laborales | Manual PRL | alumno | 15 | 8,00 | 120,00 | Exento (0 %) |
| Prevención de riesgos laborales > Servicios aparte (IVA 10 %) | Coffee break | alumno·día | 45 | 4,00 | 180,00 | Reducido (10 %) |
| | | | | | **1.480,00** | |

Esto es lo que ya sale de tu modelo y lo que falta:

| Dato que pide el ERP | De dónde sale en tu modelo | Estado |
|---|---|---|
| Número del presupuesto | `presupuesto.numero` | ✅ Ya está |
| Cliente (id del cliente **en el ERP**) | `cliente.id` es el id de **tu** tabla de clientes, no el del ERP | ❌ Cambio B3 |
| Referencia que devuelve el ERP y versión | — | ❌ Cambio B4 |
| Agrupación | `curso.nombre` | ✅ La construyo en el código |
| Concepto | `servicio.nombre` o `linea_presupuesto.detalle` | ✅ Ya está |
| Unidad (hora, alumno…) | — | ❌ Cambio B2 |
| Cantidad | `linea_presupuesto.cantidad` | ✅ Ya está |
| Precio unitario | `linea_presupuesto.precio_unitario` | ✅ Ya está (escrito a mano) |
| Importe y total | cantidad × precio | ✅ Lo calculo en el código |
| IVA (código y porcentaje) | — | ❌ Cambio B1 |
| Qué líneas se mandan | `linea_presupuesto.vigente = 1` | ✅ Tu columna `vigente` sirve tal cual |

---

## A. Arreglos para que el script cargue

Los he comprobado cargando tu script en MariaDB 10.4, la versión que trae XAMPP.

### A1 · Exportar sin la palabra `VISIBLE`

**Qué pasa:** cada `CREATE TABLE` con índices falla con `ERROR 1064 (42000) ... near 'VISIBLE'`, y solo se crean las tablas que no tienen índices.

**Por qué:** `VISIBLE` es una palabra de MySQL 8 que MariaDB no entiende. Workbench la añade porque exporta pensando en MySQL 8.

**Qué te pido:** en Workbench, *Model → Model Options → MySQL*, pon como versión de destino (*Target MySQL Version*) la **5.7** y vuelve a exportar. Así deja de escribir `VISIBLE`. Si no encuentras la opción, también vale borrar `VISIBLE` del script exportado.

### A2 · `curso.nombre`: quitar `ascii` y ampliar textos

**Qué pasa:** al guardar un curso llamado "Prevención de riesgos" da `ERROR 1366: Incorrect string value`.

**Por qué:** la columna `nombre` tiene el juego de caracteres `ascii`, que no admite tildes ni eñes. El resto del esquema ya usa `utf8mb4`.

**Qué te pido:**
- Quita el juego de caracteres de esa columna, para que use el de la tabla (`utf8mb4`).
- Amplía la longitud:
  - `curso.nombre` tiene 45 caracteres: "Desarrollo de aplicaciones backend con Java y SQL" ya no cabe. Te propongo **150**.
  - `curso.descripcion` también tiene 45: te propongo **240**, igual que `modulo.descripcion`.

### A3 · Añadir `AUTO_INCREMENT` donde falta

**Qué pasa:** al insertar un presupuesto sin indicar el id da `ERROR 1364: Field 'id' doesn't have a default value`.

**Por qué:** el comentario de la columna dice "Clave primaria autoincrementada", pero no tiene marcada la casilla *AI*. Pasa en 4 tablas: **`presupuesto`, `alumno`, `material` y `matriculacion`**.

**Qué te pido:** marca *AI* en el `id` de esas 4 tablas.

---

## B. Cambios para poder mandar presupuestos al ERP

### B1 · Tipos de IVA, e IVA en cada línea

**Qué te pido:**
1. **Una tabla nueva, `tipo_iva`**, al estilo de tus tablas de estados:
   - `id` (TINYINT);
   - `codigo`: un texto corto, que es lo que se manda al ERP;
   - `nombre`;
   - `porcentaje`: decimal con 2 decimales, por ejemplo 21.00.
2. **En `linea_presupuesto`, una columna `tipo_iva_id`** obligatoria, con clave foránea a `tipo_iva`.

Filas iniciales de ejemplo (**hay que confirmar los tipos con la asesoría**):

| codigo | nombre | porcentaje |
|---|---|---|
| EXENTO_FORM | Exento (formación) | 0.00 |
| GENERAL | General | 21.00 |
| REDUCIDO | Reducido | 10.00 |

**Por qué:**
- En un mismo presupuesto puede haber líneas con IVA distinto: la formación puede estar exenta y el coffee break no.
- El ERP no tiene tabla de IVA, así que cada línea tiene que viajar con su código **y** su porcentaje.

**Por qué en la línea y no solo en el servicio:** es la línea la que se factura. Así se puede corregir una línea concreta sin tocar el catálogo de servicios.

**Una regla del ERP que resuelvo yo en el código:**
- En el ERP, todas las líneas de una misma agrupación deben llevar el mismo IVA.
- Por eso, las líneas con un IVA distinto del resto del curso irán a una agrupación aparte, como "Servicios aparte (IVA 10 %)" en el ejemplo.
- No necesitas ninguna columna para esto.

### B2 · Unidad de medida del servicio

**Qué te pido:** en `servicio`, una columna **`unidad`** con una lista cerrada de valores:

| Valor | Se cuenta por | Ejemplo |
|---|---|---|
| `hora` | horas | docencia, aula por horas |
| `dia` | días | conserjería, aula por jornada |
| `alumno` | alumnos | manual, diploma |
| `alumno_dia` | alumno y día | coffee break, comida |
| `alumno_hora` | alumno y hora | plataforma online |
| `grupo` | grupos o aulas | licencia, kit de aula |
| `ud` | unidades sueltas o importe fijo | transporte, gestión |

Puedes hacerla como prefieras, siguiendo tu estilo: una tabla `unidad` con `id` y `nombre`, como tus tablas de estados, o una columna con lista cerrada. Lo único importante es que lo que se guarde sean esos textos, porque son los que acepta el ERP.

**Por qué:**
- El ERP muestra y factura "20 **h** × 50 €", no "20 × 50 €".
- Sin unidad, no se sabe si 20 son horas, alumnos o días.

**Por qué en el servicio:** un mismo servicio siempre se cuenta igual. Si un aula se alquila unas veces por horas y otras por días, son dos servicios: "Aula (hora)" y "Aula (jornada)".

Como los precios se escriben a mano, la unidad **no calcula nada**: solo dice en qué se mide la cantidad.

### B3 · Enlace del cliente con el ERP

**Qué te pido:** en `cliente`, una columna **`empresa_id`** (entero sin signo; se puede dejar vacía mientras el cliente no esté dado de alta en el ERP).

**Por qué:**
- En el ERP, todo cliente (empresa o particular) es una fila de su tabla `empresas`, y el ERP identifica al cliente **por ese id**.
- Tu tabla `cliente` tiene sus propios ids, que no coinciden con los suyos.
- Para mandar un presupuesto necesito saber qué fila de `empresas` corresponde a tu cliente.

**Sin clave foránea por ahora:** la tabla `empresas` no está en tu esquema, así que de momento será una columna normal. La clave foránea se añadirá al integrar el módulo en el ERP. Entonces podremos decidir si `cliente` desaparece y se usa directamente `empresas`, para no tener los clientes repetidos.

### B4 · Referencia del ERP y versión del presupuesto

**Qué te pido:** en `presupuesto`, dos columnas:
- **`ref_erp`:** texto de hasta 40 caracteres. Vacía hasta que se manda el presupuesto.
- **`version`:** número entero que empieza en 1.

**Por qué `ref_erp`:**
- Cuando formación manda un presupuesto, el ERP crea el suyo y **devuelve su referencia** (por ejemplo, `PRE-2026-0457`).
- Hay que guardarla para tres cosas:
  1. **Anular:** el ERP solo anula si le das su referencia.
  2. **Reenviar** el presupuesto corregido.
  3. **Reconocer las respuestas del ERP:** cuando el cliente acepta o rechaza, el ERP nos avisa citando su referencia y la nuestra.

**Por qué `version`, y cómo encaja con tu `vigente`:**
1. Si se cambian las líneas de un presupuesto ya enviado, las antiguas pasan a `vigente = 0`, como ya tienes previsto.
2. Se crean las nuevas, `version` sube en 1 y se manda de nuevo **completo**.
3. El ERP necesita el número de versión para saber que es una corrección y no un presupuesto nuevo.

**Límite:** si el ERP ya le ha mandado el presupuesto al cliente, no admite más versiones. En ese caso se anula y se hace un presupuesto nuevo. Esto lo gestiono yo en el código.

---

## C. Filas iniciales de las tablas de estados (no cambian la estructura)

Tus tablas `estado_presupuesto` y `estado_curso` no traen filas. Te propongo estas, porque el código reacciona a esos estados:

**`estado_presupuesto`**

| Estado | Cuándo |
|---|---|
| Borrador | Se está preparando; aún no se ha mandado al ERP |
| Enviado | Mandado al ERP: `ref_erp` ya tiene valor |
| Aceptado | El ERP avisa de que el cliente lo ha aceptado |
| Rechazado | El ERP avisa de que el cliente lo ha rechazado |
| Anulado | Anulado: por ejemplo, sustituido por otro presupuesto |

**`estado_curso`**

| Estado | Qué provoca |
|---|---|
| Previsto | Nada |
| En curso | Avisa al ERP de que el curso **ha empezado**: puede facturar el primer hito |
| Finalizado | Avisa al ERP de que el curso **ha terminado**: puede facturar el resto |
| Cancelado | Avisa al ERP de que el curso **se ha cancelado** |

En tu modelo, un `curso` es un grupo concreto con fechas y lugar. Es justo lo que el ERP necesita para facturar por hitos. Por eso no hace falta ningún cambio: con estos estados basta.

---

## Lo que NO cambia

- **Los precios se escriben a mano** en `linea_presupuesto.precio_unitario`. No hay tarifas ni cálculos automáticos.
- **`curso`, `modulo`, `material` y `contrato_docencia`** siguen igual. Los costes que guardan son internos: **nunca se mandan al ERP**.
- **`usuario`, `empleado`, `alumno` y `matriculacion`** siguen igual, salvo el `AUTO_INCREMENT` (A3).
- **Tu forma de nombrar** (tablas en singular, tablas de estados con id TINYINT, comentarios en cada columna) se mantiene.

---

## Para más adelante (no hace falta ahora)

Lo dejamos para cuando el módulo esté integrado en el ERP general. Te lo apunto para que no te pille por sorpresa:

1. **Número de presupuesto único:** `presupuesto.numero` no impide que dos presupuestos tengan el mismo número.
2. **Fechas opcionales en `curso`:** ahora son obligatorias, así que para presupuestar un curso hay que inventarse las fechas antes de que el cliente acepte.
3. **Cantidades con decimales** (por ejemplo, 7,5 días) y **precios con 4 decimales**.
4. **Copiar el porcentaje de IVA en la línea:** si un día cambia el porcentaje de un tipo, los presupuestos antiguos no cambiarían.
5. **Módulo en la línea** (`linea_presupuesto.modulo_id`), para agrupar las líneas por módulo dentro del curso.
6. **Catálogo de cursos reutilizable:** ahora cada curso es un grupo concreto, así que vender dos veces el mismo curso obliga a crear sus módulos otra vez.
7. **Cursos abiertos con alumnos de varias empresas o particulares:**
   - el ERP necesitará el NIF y el email del alumno particular;
   - quién paga cada matrícula;
   - la referencia del pedido en el ERP.
8. **Usuarios y Laravel:**
   - `usuario.fecha_verificacion_correo` es obligatoria, y Laravel crea los usuarios sin ella.
   - Los comentarios de `correo_electronico`, `fecha_verificacion_correo` y `activo` están cruzados.
   - Laravel espera nombres como `password` y `remember_token` (aunque se puede configurar).

---

## Cómo comprobamos que está

1. El script exportado **carga sin errores en el MariaDB de XAMPP**.
2. Se puede guardar un curso con tildes y un presupuesto sin indicar el id.
3. Con un presupuesto de prueba, una consulta sobre tus tablas devuelve **todos los datos de la tabla del ejemplo**: agrupación, concepto, unidad, cantidad, precio, IVA y porcentaje, más el `empresa_id` del cliente. Esa consulta la preparo yo cuando tengas los cambios.

Gracias. Si algo no encaja con cómo lo tenías pensado, lo hablamos.
