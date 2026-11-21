# plan_consenso: contexto del proyecto

> Documento para retomar el trabajo en otro ordenador o en otra sesión. Recoge lo que **no** está en `modelo_presupuestos.sql` ni en `contrato_servicio_general.php`:
> - quién es quién;
> - las reglas de negocio y su porqué;
> - el algoritmo de cálculo;
> - las decisiones tomadas y las descartadas;
> - el estado del ERP;
> - cómo se prueba todo;
> - lo que queda pendiente.
>
> Última actualización: 2026-11-19.
>
> **⚠️ CAMBIO DE RUMBO (2026-11-19).** Formación es un trabajo **en grupo**, y el modelo de datos lo ha creado **Jorge** (`Jorge_modelo.sql`). El usuario se adapta a él.
> - **Precios escritos a mano en cada línea** (`linea_presupuesto.precio_unitario`). La tarifa por alumno, el reparto y el mínimo de las secciones 3 y 4 quedan **aparcados**.
> - Al modelo de Jorge se le piden solo los cambios mínimos para generar el `Documento`: ver `PETICION_CAMBIOS_JORGE.md`.
> - Las deficiencias de su modelo se mejorarán **cuando el módulo esté integrado en el ERP general**.
> - **El contrato, el simulador y `entrega_erp/` siguen valiendo:** no dependen de las tablas.
> - `modelo_presupuestos.sql` (v0.5) queda como referencia de un diseño más completo, no como el modelo del grupo.
>
> **Si eres Claude:** lee esto entero antes de proponer cambios. Comprueba en "Supuestos pendientes" si alguna duda ya tiene respuesta antes de volver a preguntarla. No repropongas lo que aparece en "Descartado".

---

## 1. Qué es y quién es quién

**plan_consenso** es el **módulo de FORMACIÓN** de una consultora: PHP + Laravel + Blade + MySQL/MariaDB. Cubre:
- el catálogo de cursos y módulos;
- el cálculo de lo que se cobra (cotizaciones in company e inscripciones en convocatorias abiertas);
- la ejecución: ediciones, docentes, alumnos y matrículas.

| Quién | Qué lleva |
|---|---|
| **El usuario** (dueño de este proyecto) | **Toda la formación**. Diseña primero el modelo relacional (SQL) y después las entidades Eloquent |
| **Jorge** (compañero de grupo en formación) | Autor del **modelo de datos de formación** (`Jorge_modelo.sql`, MySQL Workbench). El usuario se adapta a su forma de trabajar |
| **El otro desarrollador** ("él") | El **ERP** (`ERP_consultoria`): presupuestos, facturas, cobros y clientes de **todos** los servicios de la consultoría (auditorías, eventos, catering... y lo que le manda formación) |

Reglas acordadas con el usuario:

1. **Él se adapta al proyecto del usuario.** El usuario solo se adapta si el cambio es fácil para él.
2. **No se toca el código del ERP**: solo se lee. Para probar algo contra él se hace una copia (sección 11).
3. **Se trata como si él fuera el único desarrollador del ERP.** Su `REPARTO_TRABAJO_ERP.md` habla de un equipo de 4 personas: los otros dos no existen ("son fantasmas") y no hay nada que hablar con ellos.
4. **Formación es del usuario.** El ERP tiene tablas y pantallas de formación antiguas, y **las retira él**.
5. **Formación manda líneas detalladas y TODAS con precio**, sin preocuparse de lo que verá el cliente: cómo se presentan es cosa del ERP.

## 2. Ficheros del proyecto

| Fichero | Qué es |
|---|---|
| `modelo_presupuestos.sql` | **Modelo relacional v0.5.** 19 tablas propias, 3 vistas, un esqueleto de `empresas` (la del ERP) y datos de ejemplo. Se carga en un esquema vacío |
| `contrato_servicio_general.php` | **Contrato con el ERP v0.5**, todo en un fichero para leerlo y discutirlo. Es la **fuente**: si cambia el contrato, se cambia aquí |
| `entrega_erp/` | **Paquete para el otro desarrollador**: el contrato partido en un fichero por clase y el **simulador** del módulo de formación. Instrucciones para él en `entrega_erp/LEEME.md` |
| `herramientas/partir_contrato.php` | Genera `entrega_erp/app/Contratos/ServicioGeneral/` desde el contrato. **Ejecútalo cada vez que cambie el contrato** |
| `herramientas/prueba_contrato.php` | Prueba rápida del contrato (sin Laravel ni BD) |
| `herramientas/prueba_simulador.php` | Prueba del simulador contra un ERP falso que cumple y otro que incumple (sin Laravel ni BD) |
| `herramientas/plantillas_desde_bd.php` | Regenera los JSON de ejemplo del simulador desde la BD de prueba |
| `herramientas/verificacion_erp/` | ERP falso y prueba auxiliar para verificar el simulador en una copia del ERP. No se entregan |
| `CONTEXTO.md` | Este documento |
| `CLAUDE.md` | Lo carga Claude Code al abrir el proyecto: reglas básicas y aviso de leer este documento |
| `EXPLICACION.md` | El modelo paso a paso con un ejemplo: Backend, 30 alumnos, 2 grupos, 22.200 € |
| `Jorge_modelo.sql` | **Modelo de datos del grupo**, creado por Jorge. Carga en MySQL 8.4 (Laragon), pero no en MariaDB, por `VISIBLE`; no importa, porque todo el grupo usa Laragon. Tiene los fallos A1 y A2 de la petición |
| `PETICION_CAMBIOS_JORGE.md` | Petición de cambios mínimos a Jorge (2026-11-19; actualizada el 2026-11-20): 2 arreglos (tildes en `curso.nombre` y `AUTO_INCREMENT`) y 4 cambios para el `Documento` (IVA, unidad, cliente → `empresas`, `ref_erp` + `version`), más los estados iniciales y lo que queda para más adelante |
| `GUIA_JORGE_INTEGRACION_ERP.md` | Guía para Jorge (2026-11-21), para mandar por correo: los cambios de su modelo, la interfaz y los eventos en detalle, la estructura del `Documento` y sus líneas, el simulador y el stub, y los pasos para meter su modelo en el ERP (issue, rama, migraciones, claves foráneas, modelos y PR) |
| `EXPLICACION_2.md` | Explicaciones del 2026-11-19: interfaz frente a eventos, cómo el modelo se convierte en las líneas del `Documento`, tarifa frente a coste más margen, y los cuatro modos de precio que se plantearon en la v0.1 |

## 3. Reglas de negocio (y su porqué)

### Catálogo
- **Dos niveles: curso → módulos.** Un curso agrupa módulos (`curso_modulo`, con orden).
  - La idea inicial era una tabla muchos a muchos curso–curso; se descartó por esta estructura, más simple.
  - Los módulos se venden sueltos: **un módulo suelto es un curso de un solo módulo** (ejemplo: `CUR-PRL`).
- **Recurso** = cualquier cosa que cuesta dinero para impartir un curso, descrita en **genérico**. Responde a tres preguntas:
  - qué es: `tipo` (docencia, espacio, material, servicio) y `nombre`;
  - cómo se cuenta: `unidad_calculo`;
  - cuánto cuesta una unidad: `coste_unitario`.
- **Un recurso es un perfil, no una persona** ("Docente Java senior", no "Ana López"). Es como el escandallo de una cocina: la receta dice "200 g de harina", no qué paquete de la despensa. La persona concreta se asigna en la edición.
- **Receta** = `modulo_recurso` y `curso_recurso`: qué recursos consume cada módulo, o el curso entero, con un `factor` y `horas` opcionales.
  - `facturar_aparte = TRUE`: el recurso no entra en la tarifa. Lleva su propio precio de venta y su IVA (ejemplo: el coffee break).
- **Formato** (`curso_formatos`): cada curso puede tener varios (intensivo, extensivo...). Cada formato tiene:
  - su **ritmo** (`horas_dia`);
  - **su tarifa por alumno** (`precio_alumno`): la tarifa **cambia según el formato**; el extensivo es más caro porque hay más días de conserjería;
  - su **mínimo de alumnos** (`min_alumnos`).

### Tarifa y facturación
- **La tarifa es por alumno y NO depende del cliente.** El usuario avisó de que "puede que se arrepienta". Punto de extensión si cambia: una tabla de tarifas o descuentos por cliente que modifique `precio_alumno` al cotizar. La cotización ya copia el precio, así que no afecta a lo ya cotizado.
- **Se factura lo presupuestado** (no lo realmente consumido).
- **Mínimo in company:** se factura como mínimo `min_alumnos` por grupo: `alumnos_facturables = GREATEST(alumnos, grupos × min_alumnos)`. En una convocatoria abierta, el mínimo decide si se lanza.
- **Grupos:** si hay demasiados alumnos para un grupo, se divide. Grupos sugeridos = `CEIL(alumnos / max_alumnos_grupo)`. **Cada grupo es una edición.**
- **Hay varios tipos de IVA.** Los códigos de ejemplo (`EXENTO_FORM` 0 %, `GENERAL` 21 %, `REDUCIDO` 10 %) son **ilustrativos: hay que confirmarlos con la asesoría**.
  - Lo incluido en la tarifa lleva el IVA del curso (`cursos.tipo_iva_id`).
  - Lo que se cobra aparte lleva el suyo.
- **Facturación por hitos ligados a la ejecución** (por ejemplo, un 70 % al terminar). Formación **avisa**: edición iniciada, finalizada o cancelada. **El ERP decide** cuánto factura en cada hito y cómo lo reparte entre grupos.

### Docentes
- Hay docentes de **plantilla** y **autónomos**.
- **Al cotizar se usa el coste del PERFIL** (el recurso). El coste real del docente asignado se guarda en `edicion_modulos.coste_hora`, para comparar después. Ejemplo: Java con un autónomo a 50 €/h frente a 45 €/h del perfil.
- `docente_recurso` dice qué perfiles cubre cada docente.
- **Las facturas de los autónomos no son asunto de este proyecto.**

### Convocatorias abiertas e inscripciones
- Hay cursos abiertos con **alumnos de distintas empresas y particulares**. Se **inscriben directamente**, sin presupuesto previo.
- Una inscripción la paga una **empresa** o un **particular**. El particular es el propio alumno.
- **La plaza se confirma AL COBRAR.** Hasta entonces queda reservada hasta `reservada_hasta`, para no vender más plazas que el aforo sin bloquearlas para siempre.
  - Una reserva vencida ya no ocupa plaza en `v_edicion_ocupacion`, aunque el proceso programado aún no la haya pasado a `caducada`.
  - **El mínimo de una abierta se mide solo con plazas cobradas.**
- **Particulares:** la primera vez, formación manda sus datos y el ERP les crea una fila en `empresas` con el rol 'particular'. Formación guarda ese id en `alumnos.empresa_id` para las compras siguientes.
- **Matrícula** = alumno con nombre y apellidos en una edición. En una abierta, cuelga de la inscripción que cubre su plaza y solo asiste si esa inscripción está confirmada.

## 4. El cálculo: de un curso a líneas con precio

**Este algoritmo todavía no está programado.** En el SQL solo están las tablas y los datos de ejemplo calculados a mano. Es el corazón de formación (el "motor de precios").

### 4.1 Cantidades (`unidad_calculo`)
`A` = alumnos · `G` = grupos · `f` = factor de la receta · `h` = horas (del módulo o del curso) · `d` = días

| Unidad | Cantidad | Ejemplo |
|---|---|---|
| `hora` | h × G × f | docente, aula por horas |
| `dia` | d × G × f | conserjería, aula por jornada |
| `alumno` | A × f | manual, diploma |
| `alumno_hora` | A × h × f | plataforma e-learning |
| `alumno_dia` | A × d × f | coffee break, comida |
| `grupo` | G × f | licencias, kit de aula ("material por aula") |
| `ud` | f | importe fijo, una vez por cotización |

- **Días de un módulo:** se reparten en proporción a sus horas: `d = ROUND(días_curso × h_módulo / h_curso, 2)`.
- **Días del curso:** `CEIL(horas / horas_dia)` como sugerencia; debe cumplirse `dias × horas_dia ≥ horas`.
- **Cantidades con 2 decimales como mucho**, como en el ERP.

### 4.2 Precio: la tarifa repartida en proporción al coste
1. Tarifa a repartir = `alumnos_reales × precio_alumno`. El hueco hasta el mínimo va aparte (4.3).
2. `k = tarifa a repartir / coste total de los recursos incluidos` (sin los de `facturar_aparte`).
3. Para cada línea: `precio_unitario = ROUND(coste_unitario × k, 4)` e `importe = ROUND(cantidad × precio_unitario, 2)`.
4. **Residuo de redondeo:** si la suma de importes no da la tarifa exacta, la diferencia se aplica a **la línea de menor cantidad**:
   - su importe se corrige;
   - `precio_unitario = ROUND(importe_corregido / cantidad, 4)`.

   Con 4 decimales en el precio, cualquier importe al céntimo es alcanzable si la cantidad es ≤ 100.
5. **Resultado:** todas las líneas llevan el mismo margen, y la suma cuadra al céntimo con la tarifa.

**Ejemplo COT-2026-0001** (Backend intensivo, 15 alumnos, 1 grupo, 120 h en 15 días, 680 €/alumno):
- **Costes incluidos:**

  | Concepto | Cálculo | Coste |
  |---|---|---|
  | Docencia Java | 60 h × 45 | 2.700 |
  | Aula informática (Java) | 60 h × 12 | 720 |
  | Manual Java | 15 × 25 | 375 |
  | Docencia BBDD | 40 h × 40 | 1.600 |
  | Aula informática (SQL) | 40 h × 12 | 480 |
  | Licencia BBDD | 1 × 200 | 200 |
  | Docencia PRL | 20 h × 35 | 700 |
  | Aula estándar | 20 h × 6 | 120 |
  | Manual PRL | 15 × 6 | 90 |
  | Conserjería | 15 días × 30 | 450 |
  | **Total** | | **7.435 €** |

- **Reparto:** k = 10.200 / 7.435 = 1,371890. Por ejemplo, la docencia Java queda a 61,7350 €/h → 3.704,10 €. Aquí el residuo sale 0.
- **Coffee break (aparte):** 225 alumno·día × 4 € = 900 €, con IVA reducido. Coste 562,50 €.
- **Resumen:** venta 11.100 €, coste 7.997,50 €, margen 3.102,50 €. Lo comprueba la vista `v_cotizacion_margen`.

**Ejemplo COT-2026-0002** (PRL in company, 5 alumnos, mínimo 8, 120 €/alumno):
- **Reparto:** se reparten 5 × 120 = 600 € sobre un coste de 850 € (k = 0,705882).
- **Residuo:** los importes suman 600,01. El −0,01 va al manual (cantidad 5, la menor): 21,18 → 21,17, y su precio pasa a 4,2340.
- **Línea de mínimo:** 3 alumnos × 120 € = 360 €.
- **Resumen:** total 960 € = 8 × 120. Coste 850 €, margen 110 €.

### 4.3 Tipos de línea (`lineas.tipo`)
| Tipo | Qué es |
|---|---|
| `recurso` | Recurso incluido en la tarifa; su precio es su parte del reparto |
| `aparte` | Recurso con `facturar_aparte`: su precio de venta y su IVA, fuera del reparto |
| `minimo` | Plazas hasta el mínimo facturable: `(alumnos_facturables − alumnos) × precio_alumno`, en una línea propia |
| `plaza` | Plaza en convocatoria abierta. **Una línea por módulo:** el precio de la plaza se reparte entre los módulos en proporción a su coste, con el mismo algoritmo |

- **Consecuencia conocida del mínimo en línea aparte:** con pocos alumnos, las líneas de recursos quedan **por debajo de su coste** y el margen lo pone la línea de mínimo.
- **Alternativa no elegida** (solo cambia una regla del cálculo): repartir también el mínimo entre los recursos.

### 4.4 Agrupación e identificación
- **`agrupacion`** = un **concepto** de la propuesta del ERP, por niveles separados por `>`:
  - módulos: `Curso X (formato) > Módulo: Y`;
  - recursos del curso: `Curso X (formato)`;
  - lo que se cobra aparte: `Curso X (formato) > Servicios aparte`;
  - abiertas: `Curso X · CODIGO-EDICION`.
- **Regla: un solo IVA por agrupación**, para que el ERP pueda facturar por concepto. Por eso lo que se cobra aparte va en su propia agrupación. `Documento` lo comprueba al construirse.
- **Cada línea viaja con `ref = "{referencia}/{orden}"`** (por ejemplo `COT-2026-0001/3`), para que el ERP pueda citarla en una factura parcial.
- **Las líneas son una COPIA (snapshot):** nunca se recalculan desde el catálogo después de enviadas. Lo mandado queda en `envios.payload`.
- **Costes y márgenes NUNCA salen de formación** (`lineas.coste_unitario` y `coste_total` son internos).

## 5. Estados

| Entidad | Estados | Notas |
|---|---|---|
| `cotizaciones` | `borrador` → `enviada` → `aceptada` / `rechazada`; `anulada` | Ver el detalle de `enviada` y `anulada` debajo |
| `inscripciones` | `pendiente` → `reservada` → `confirmada` / `caducada`; `anulada` | `reservada` al registrar el pedido (con `reservada_hasta`). `confirmada` con `PedidoPagado` (y `pagada_at`). `caducada` por un proceso programado, que además llama a `anular()` |
| `ediciones` | `planificada` → `en_curso` → `finalizada`; `cancelada` | En las cerradas, cada cambio lanza `EdicionIniciada`, `EdicionFinalizada` o `EdicionCancelada`. Si se cancela una abierta, se anulan los pedidos de sus inscripciones |
| `matriculas` | `activa` / `baja` | |

Detalle de las cotizaciones:
- **`enviada`:** `registrarPresupuesto()` devuelve `presupuesto_ref`. Mientras el ERP la tenga en borrador, se pueden mandar versiones nuevas (sube `version`).
- **`anulada`:** también cuando se sustituye. Si el ERP ya mandó el presupuesto al cliente, lanza `PresupuestoBloqueado`. Entonces se anula y se crea una cotización nueva con `sustituye_id`.

Ediciones:
- **Cerrada:** nace al llegar `PresupuestoAceptado`, una por grupo, repartiendo los alumnos (por ejemplo, 23 alumnos en 2 grupos → 12 + 11).
- **Abierta:** se programa en el catálogo.

**Sin decidir:** quién cambia el estado de una edición. Lo más simple es que el coordinador lo haga a mano con un botón; la alternativa es un proceso programado.

## 6. Integración con el ERP

### Decisión: misma aplicación Laravel y misma base de datos, todo síncrono
El usuario pidió "lo más fácil". El módulo entrará en el repositorio del ERP.

- **Órdenes** (formación necesita respuesta): la interfaz `ServicioGeneral`, con `registrarPresupuesto`, `registrarPedido` y `anular`. La implementa el ERP y formación la llama.
- **Hechos** (nadie espera respuesta): eventos de Laravel en los dos sentidos.
  - Formación lanza `EdicionIniciada`, `EdicionFinalizada` y `EdicionCancelada`.
  - El ERP lanza `PresupuestoAceptado`, `PresupuestoRechazado` y `PedidoPagado`.
- **Todo dentro de la transacción de quien llama:** si una parte falla, se deshace todo. Por eso **no hay** bandeja de salida, cola, reintentos ni claves de idempotencia. `envios` es solo un **registro** de lo mandado, para auditar.
- **Precio de esta sencillez:** si el código del ERP falla, el usuario de formación ve el error al pulsar "Enviar". Es lo correcto.
- **Si algún día se separan las aplicaciones,** solo cambia la implementación de la interfaz, que pasaría a ser un cliente HTTP, y los eventos pasarían a ser webhooks.
- **Nunca se escribe en las tablas del otro.** Única excepción: **`empresas`** (el maestro de clientes del ERP). Formación la **lee** y guarda `empresa_id` con clave foránea, pero no escribe.

Cómo será el envío en formación (esquema):
```php
DB::transaction(function () use ($id) {
    $cot = Cotizacion::lockForUpdate()->findOrFail($id);       // evita el doble clic
    $doc = $this->documentos->deCotizacion($cot);               // v_lineas_contrato → Documento
    $ref = $this->servicioGeneral->registrarPresupuesto($doc);  // código del ERP, misma transacción
    $cot->update(['estado' => 'enviada', 'presupuesto_ref' => $ref]);
    Envio::create(['tipo' => 'presupuesto', 'cotizacion_id' => $cot->id,
                   'payload' => json_encode($doc), 'respuesta_ref' => $ref]);
});
// PresupuestoBloqueado → anular() + cotización nueva con sustituye_id (fuera de esa transacción)
```

Lo que harán los listeners de formación (todavía sin programar):
- **`PresupuestoAceptado`:**
  - ignora el evento si `origen` no es 'formacion';
  - comprueba que la versión es la última mandada;
  - crea las ediciones cerradas y pone la cotización en `aceptada`.
- **`PresupuestoRechazado`:** cotización → `rechazada`.
- **`PedidoPagado`:** si la inscripción sigue `reservada`, la pasa a `confirmada` con `pagada_at`. Si ya caducó, no confirma nada: el pedido estaba anulado y el reembolso es cosa del ERP.

### Reglas del contrato que no son obvias
Están todas en `contrato_servicio_general.php`. Las que más se olvidan:
- **Dinero y cantidades como string con decimales fijos, nunca float:**
  - cantidad: hasta 2 decimales;
  - precio: 4 decimales;
  - importes: 2 decimales;
  - porcentaje de IVA: 2 decimales.
- **Cada línea lleva el código de IVA y el porcentaje**, porque el ERP no tiene tabla de IVA.
- **Versiones de un presupuesto:**
  - una versión nueva **devuelve la misma referencia**;
  - un alta repetida (misma referencia, sin `refExterna`) lanza una excepción y no duplica;
  - solo se admiten versiones mientras el presupuesto está en borrador.
- **Referencias del ERP:** como mucho 40 caracteres.
- **Particular nuevo con un NIF que ya existe:** el ERP **reutiliza** la ficha en vez de duplicarla.
- **Excepciones:** formación solo distingue `PresupuestoBloqueado`; cualquier otra deshace la operación.

### Cómo encaja en el ERP y qué tiene que hacer él
| Contrato | Su modelo |
|---|---|
| Documento de presupuesto | `propuestas` + `propuesta_destinatarios` + `propuesta_versiones` (snapshot JSON) |
| Agrupación | `conceptos_propuesta` |
| Línea | `partidas_concepto_propuesta` |
| Cliente | `empresas.id` (particular = fila con rol 'particular') |
| `PresupuestoAceptado` | Su decisión del encargo (`AceptarPropuestaService::decidir`) |
| `anular()` | Estado `cancelada` |
| `PedidoPagado` | Cobros (`cobros`) que cubren la factura |

Su lista de tareas está en la cabecera del contrato:
1. Añadir a `propuestas` el origen y `referencia_origen`, y no dejar editar desde su formulario las que vienen de formación.
2. En sus partidas, añadir `ref_origen` y `porcentaje_iva`, y ampliar `precio_unitario` a DECIMAL(12,4), también en `lineas_factura`.
3. Registrar pedidos ya aceptados (propuesta y encargo de una vez).
4. Dar de alta a los particulares como empresas.
5. Lanzar los eventos, y lanzar `PresupuestoBloqueado` cuando toque.
6. Retirar sus tablas de formación. **Su `cursos` choca de nombre con la de formación.**

Pendiente de acordar con él: su `decidir()` crea un proyecto y un trabajo por concepto al aceptar. ¿Debe hacerlo también con los presupuestos de formación?

## 7. El ERP por dentro (revisado el 2026-11-18)

- **Ruta y tecnología:** `C:\Users\CursoT\proyectos\proyecto_practicas\escuela\ERP_consultoria`, en Git (GitHub `campusedx/ERP_consultoria`). Laravel **13.42**, PHP **^8.3**. Base de datos MariaDB o MySQL: su `.env.example` usa `DB_CONNECTION=mysql`, y su volcado `erp_consultoria.sql` se generó con MariaDB 10.4. Su esquema está en migraciones, y hay un volcado en `erp_consultoria.sql`.
- **Comercial, bastante avanzado:**
  - propuestas con versiones (snapshot JSON), destinatarios con decisión independiente y encargos;
  - solo se editan borradores no enviados;
  - importes con 2 decimales y aritmética entera en céntimos;
  - transacciones con `lockForUpdate`.
- **Facturación, embrionaria:**
  - `facturas`, `lineas_factura` y `cobros` son un mantenimiento genérico (`config/erp.php`);
  - no hay servicio que genere facturas ni IVA (impuestos = 0);
  - `facturas.empresa_id` y `facturas.encargo_id` son obligatorios.
- **Formación antigua, a retirar:** `cursos`, `ediciones_curso`, `inscripciones_edicion`, `participantes_curso`, `sesiones_curso`, `sesion_docente`, `edicion_docente`, `edicion_empresa`, `centros_formacion`, `edicion_centro`, `centro_gestor`, `asistencias_sesion`, `documentos_formacion` y `curso_proyecto`.
  - Tiene cosas que formación aún no tiene: sesiones con calendario, asistencias, centros, documentos y calificaciones. Si se quieren, hay que añadirlas al modelo de formación.
- **Datos que comparte:** `personas` (internos y externos, con `coste_hora`) y `espacios`. Formación **no** las usa de momento: alumnos, docentes y aulas son tablas propias (sección 9).
- **Pruebas:**
  - usan SQLite en memoria; Laravel descubre solo los comandos de `app/Console/Commands` y los listeners de `app/Listeners`;
  - su batería tenía **1 prueba que ya fallaba antes de tocar nada**: `ConsultoriaAbiertaTest` › "dos empresas deciden independientemente...". Las otras 93 pasaban.

### Revisión del 2026-11-20 (copia local de `main`, sin hacer `fetch`)
- **Javier (el desarrollador del ERP) ya ha integrado el contrato:**
  - `app/Contratos/ServicioGeneral/` es idéntico a `entrega_erp`;
  - el simulador, el comando `formacion:simular`, el listener y `ContratoFormacionTest` están copiados;
  - **ha implementado `ServicioGeneralErp`** (`app/Services/Integraciones/`) y lo registra en el `AppServiceProvider`;
  - la migración `2026_11_19_100000_integracion_servicio_general_formacion` crea `integracion_formacion_documentos` (relaciona nuestra referencia con su propuesta o encargo, versión y estado) y añade a `partidas_concepto_propuesta` el `precio_unitario` con 4 decimales, `ref_origen` y `porcentaje_iva`;
  - `AceptarPropuestaService` lanza los eventos.
- **Pero su formación "antigua" NO se ha retirado: ha crecido.**
  - Entre el 17 y el 19 de noviembre añadió centros, docentes por edición, asistencias por sesión y documentos (`2026_11_17_140000`, `2026_11_20_000000`, `2026_11_21_000000`, `2026_11_19_170000`).
  - Choca con el modelo de Jorge: `cursos`/`ediciones_curso` frente a `curso`, `inscripciones_edicion`/`participantes_curso` frente a `matriculacion`, y `edicion_docente` frente a `contrato_docencia`.
  - **Hay que decidir con él y con Jorge qué formación se queda** antes de migrar nada (ver la sección 10).
- **Tablas del ERP que el modelo de Jorge duplica:** `users`/`usuarios` frente a `usuario`, `roles_acceso` frente a `rol_usuario`, `personas` frente a `empleado` y `alumno`, y `empresas` frente a `cliente`.
- **Normas del equipo** (`REPARTO_TRABAJO_ERP.md` §5 y §8):
  - nada de push directo a `main`: rama + Pull Request con al menos un revisor;
  - los cambios en modelos compartidos y migraciones se anuncian antes;
  - el esquema se comparte como migraciones, no como volcados;
  - no se modifican migraciones ya compartidas;
  - cada PR dice qué cambia, cómo probarlo y si requiere migraciones;
  - las tareas se registran con la plantilla de issue de §8 (objetivo, responsable, archivos, criterios de aceptación).

## 8. El simulador para el ERP (`entrega_erp/`)

Es un **doble de prueba** del tipo *driver*: sustituye a quien llama, que aquí es formación. Así él puede trabajar antes de que formación entre en su repositorio. Formación, por su parte, usará un *fake* de `ServicioGeneral` (una implementación falsa que devuelve referencias inventadas).

Contenido del paquete:
- **El contrato partido:** generado, permanente.
- **El núcleo del simulador:** `app/Simulador/Formacion/`, sin dependencias de Laravel salvo `EntornoLaravel`.
- **El comando** `php artisan formacion:simular`, con los escenarios `todo`, `presupuesto`, `minimo`, `pedido`, `anular`, `hitos`, `cancelacion`, `bloqueo` y `registro`, y las opciones `--empresa`, `--ref` y `--deshacer`.
- **El listener `ComprobarEventosDelErp`**, que hace de formación al recibir sus eventos (con `ESTRICTO`, lanza una excepción si algo no cuadra).
- **Las pruebas de contrato** `tests/Feature/ContratoFormacionTest.php`. Él tiene que rellenar 3 métodos: `aceptarEnElErp`, `mandarAlCliente` y `cobrarEntero`.
- **Plantillas JSON:** líneas reales sacadas de los datos de ejemplo del SQL.

Todo lo que inventa empieza por `SIM-`. Se borra entero cuando formación entre en su repositorio; solo se queda el contrato.

**Verificado el 2026-11-18** en una copia de su repositorio (PHP 8.4, SQLite):
- su batería sigue igual con el paquete instalado;
- sin implementación, las 7 pruebas de contrato se saltan;
- con un ERP falso, las 7 pasan, y fallan si el ERP acepta una versión vieja;
- el listener rechaza versiones viejas, fechas mal formadas y referencias desconocidas, deshaciendo la operación del ERP;
- `--deshacer` no deja nada en la base de datos.

## 9. Supuestos pendientes de confirmar y preguntas abiertas

| # | Supuesto o pregunta | Situación |
|---|---|---|
| 1 | La reserva de una plaza dura **3 días** | Supuesto |
| 2 | Cómo se reparte un hito entre grupos lo decide el ERP (lo normal, 1/N) | Supuesto |
| 3 | Un cobro que llega tarde (inscripción ya caducada) **no** confirma la plaza; el reembolso es del ERP | Supuesto |
| 4 | Alumnos, docentes y aulas son tablas propias, sin enlazar con `personas` y `espacios` del ERP | Supuesto (formación es del usuario) |
| 5 | El ERP reutiliza la ficha de un particular por NIF | Añadido al contrato al crear el simulador |
| 6 | Tipos y porcentajes de IVA | Ilustrativos: confirmar con la asesoría |
| 7 | Mínimo en línea propia o repartido entre los recursos | Elegido: línea propia |
| 8 | Tarifa distinta por cliente | No por ahora; el usuario puede cambiar de idea |
| 9 | Quién cambia el estado de las ediciones (a mano o con un proceso programado) | Sin decidir |
| 10 | ¿El ERP crea proyecto y trabajos al aceptar presupuestos de formación? | Acordar con él |
| 11 | No hay tabla de centros: el centro es solo `aulas.ubicacion`. Con varias sedes haría falta `centros` y `aulas.centro_id` | Sin decidir |
| 12 | La conserjería (unidad `dia`) se cuenta por grupo. Si dos grupos coinciden en fechas y en el mismo centro, se cobraría el doble. ¿Los grupos van en paralelo? | Preguntado, sin respuesta |

## 10. Próximos pasos

00. **Alojar el modelo de formación en el ERP (pregunta del 2026-11-20).** El orden es: issue → rama → migraciones → push de la rama → Pull Request. Antes hay que resolver en la issue:
    - qué formación se queda: la de Jorge o la que Javier ha ampliado en el ERP;
    - que el modelo de Jorge use `users`/`usuarios`, `personas` y `empresas` del ERP en vez de sus propias tablas;
    - los nombres de las tablas: el ERP las usa en plural.

    **Plan de PR (2026-11-20): pequeños y frecuentes**, como piden las normas del ERP, no uno al final:
    1. migraciones y modelos;
    2. envío de presupuestos (`Documento` → `registrarPresupuesto`);
    3. listeners de los eventos del ERP;
    4. pantallas.

    Un PR no borra el simulador: solo cambia los ficheros que toca. **⚠️ Trampa:** el listener del simulador (`ComprobarEventosDelErp`, con `ESTRICTO = true`) lanza una excepción con cualquier evento de origen `formacion` cuya referencia no haya mandado el simulador. Eso deshace la aceptación en el ERP. Por eso, **el PR que empiece a mandar documentos reales tiene que retirar ese listener**, o el simulador entero, acordándolo con Javier. `ContratoFormacionTest` usa el simulador: hay que adaptarlo para que pruebe el código real.
0. **Con Jorge (2026-11-19):** que aplique `PETICION_CAMBIOS_JORGE.md`. Después, preparar la consulta que saca de sus tablas todos los campos del `Documento` (el equivalente a `v_lineas_contrato`) y probarla en la base de datos desechable. El "motor de precios" del punto 3 queda aparcado mientras los precios sean a mano.
1. **Entregarle `entrega_erp/`**: copiar `app/` y `tests/` en su repositorio y registrar su implementación (ver su LEEME). Pasarle también `contrato_servicio_general.php`.
2. **Él:** implementar `ServicioGeneral`, hacer los cambios de la sección 6 y rellenar los 3 métodos de las pruebas de contrato.
3. **Formación:**
   - programar el **motor de precios** (sección 4) en PHP, con aritmética entera o bcmath, nunca float;
   - escribir el *fake* de `ServicioGeneral` para sus propias pruebas;
   - programar los listeners y el proceso programado que caduca reservas;
   - después, las entidades Eloquent y las pantallas Blade.
4. **Al entrar en el repositorio del ERP:** convertir `modelo_presupuestos.sql` en **migraciones de Laravel** (una vez que él haya retirado su `cursos`) y borrar el simulador.

## 11. Entorno y cómo se prueba

### Este ordenador (de referencia)
- **Sistema:** Windows 11.
- **Laragon** en `C:\laragon` (desde el 2026-11-20; sustituye a XAMPP y a Herd Lite, que ya no están instalados):
  - **MySQL 8.4.3**, no MariaDB: `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin`. El de Laragon escucha en el 3306 con los datos en `C:\laragon\data`. **Nunca se prueba con los datos de Laragon.**
  - **PHP 8.4.28** en el PATH (también trae 8.3.37), con `pdo_mysql`, `bcmath`, `intl` y `mbstring`, y **composer**. Sirve para el ERP, que pide PHP ^8.3.
  - En Laragon se puede cambiar la versión de MySQL o PHP: si cambia, actualiza las rutas de abajo.
- **Proyecto** en `C:\Users\CursoT\proyectos\plan_consenso`. Es un repositorio Git (rama `main`).
- **Compatibilidad comprobada el 2026-11-20 en MySQL 8.4.3:**
  - `modelo_presupuestos.sql` da los mismos resultados que en MariaDB 10.4: vistas, CHECKs y redondeo de la cantidad a 2 decimales (con la nota 1265).
  - `Jorge_modelo.sql` **sí carga** (en MariaDB fallaba por `VISIBLE`), pero sigue sin admitir tildes en `curso.nombre` y sin `AUTO_INCREMENT` en 4 tablas.
  - `prueba_contrato.php` y `prueba_simulador.php` pasan con el PHP 8.4 de Laragon.

### Base de datos desechable para el SQL
Receta probada en PowerShell 5.1, desde la raíz del proyecto, con el MySQL de Laragon:
```powershell
$my = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin'
# Una vez: crear un directorio de datos vacío (fuera del proyecto). En MySQL es mysqld --initialize-insecure (root sin contraseña)
& "$my\mysqld.exe" --no-defaults --initialize-insecure "--datadir=C:\temp\my84_prueba" --console
# Arrancar en el puerto 3399, en OTRA terminal (no toca el MySQL de Laragon)
& "$my\mysqld.exe" --no-defaults "--datadir=C:\temp\my84_prueba" --port=3399 --mysqlx=OFF "--bind-address=127.0.0.1" --console
# Cargar el modelo en un esquema vacío
& "$my\mysql.exe" -uroot -h 127.0.0.1 -P3399 -e "DROP DATABASE IF EXISTS plan_consenso_demo; CREATE DATABASE plan_consenso_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
& "$my\mysql.exe" -uroot -h 127.0.0.1 -P3399 --default-character-set=utf8mb4 plan_consenso_demo -e "source modelo_presupuestos.sql"
# Parar
& "$my\mysqladmin.exe" -uroot -h 127.0.0.1 -P3399 shutdown
```
- `--mysqlx=OFF` apaga el protocolo X, que usa su propio puerto (33060). Si no, puede chocar con el MySQL de Laragon.
- El directorio de datos antiguo de MariaDB (`C:\temp\mdb_prueba`) no sirve para MySQL: se puede borrar.
- `Jorge_modelo.sql` crea su propio esquema (`modelo`), así que se carga sin indicar base de datos: `-e "source Jorge_modelo.sql"`.

Tres trampas de PowerShell 5.1 que esta receta ya evita:
- **Argumentos con puntos:** PowerShell parte en dos los argumentos que empiezan por `-` y llevan puntos (`-h127.0.0.1` llega como `-h127`). Por eso va `-h 127.0.0.1`, separado, y los demás entre comillas.
- **Tildes y símbolos:** no cargues el SQL con `Get-Content ... | mysql`, porque estropea las tildes, la ñ, el € y el ×. Con `source` lee el fichero el propio `mysql`.
- **Arrancar dos veces seguidas:** antes de volver a arrancar sobre el mismo directorio, espera a que el servidor anterior termine de cerrarse. Si no, falla con "ibdata1 must be writable".

Qué debe salir:
- **`SELECT * FROM v_cotizacion_margen`:**
  - COT-1: esperada = repartida = 10.200, margen 3.102,50;
  - COT-2: 960 = 960, margen 110.
- **`SELECT * FROM v_edicion_ocupacion`:** en la abierta de PRL, 2 plazas cobradas, 1 reservada y 22 libres.
- **La consulta de "agrupaciones con IVA mezclado"** que hay al final del SQL debe salir vacía.

Las fechas de las reservas de ejemplo son relativas a `NOW()`, para que el ejemplo no envejezca.

### Contrato y simulador (sin base de datos)
```powershell
php herramientas/partir_contrato.php     # tras cualquier cambio en el contrato
php herramientas/prueba_contrato.php
php herramientas/prueba_simulador.php    # debe terminar en "TODO CORRECTO"
php herramientas/plantillas_desde_bd.php # solo si cambian los datos de ejemplo (necesita la BD de arriba)
```

### Verificar el simulador dentro de Laravel, en una copia del ERP
1. Copia su repositorio a una carpeta temporal **sin** `.git`, `node_modules` ni `.env`.
2. En la copia, crea un `.env` a partir de `.env.example` con `DB_CONNECTION=sqlite` y `DB_DATABASE=<ruta absoluta>\database\simulador.sqlite` (crea ese fichero vacío). Después ejecuta `php artisan key:generate` y `php artisan migrate`, con el PHP 8.4 de Laragon. La verificación original, del 2026-11-18, se hizo con Herd Lite, que ya no está instalado.
3. Copia `entrega_erp/app` y `entrega_erp/tests` en la copia. Luego:
   - `herramientas/verificacion_erp/ErpFalso.php` va a `app/Verificacion/`;
   - en el `AppServiceProvider` de la copia: `$this->app->bind(\App\Contratos\ServicioGeneral\ServicioGeneral::class, \App\Verificacion\ErpFalso::class);`;
   - `ContratoFormacionConFalsoTest.php` va a `tests/Feature/`.
4. Crea una empresa en la copia con `php artisan tinker`. Después prueba:
   - `php artisan formacion:simular` y los demás escenarios;
   - `php artisan event:list`;
   - `php artisan test --filter=ContratoFormacion`.

## 12. Historia del modelo (para no repetir discusiones)

| Versión | Qué cambió | Por qué |
|---|---|---|
| v0.1 | Primer modelo: catálogo y, todo en formación, presupuestos (`presupuestos`, `presupuesto_lineas`, `presupuesto_componentes`) y facturas | Primera propuesta |
| v0.2 | Árbol de líneas (con precio + informativas), `facturar_aparte`, días y horas por día, `plazas` muchos a muchos, `docente_recurso`; fuera `modo_precio` | Tarifa única por alumno y "mucho detalle" |
| v0.3 | **Fuera** presupuestos, facturas, clientes, el árbol de líneas y `plazas`. **Dentro** `cotizaciones`, `lineas` (todas con precio), `envios` (bandeja de salida), `curso_formatos`, `inscripciones`, `alumnos` y `matriculas` | Corrección del usuario: presupuestos y facturas son de otro desarrollador, y hay que mandarle todo con precio |
| v0.4 | Integración síncrona en la misma aplicación; `envios` pasa a registro; inscripción con reserva y confirmación al cobrar; avisos de hitos; particulares dados de alta por el ERP | Respuestas del usuario: "lo más fácil", "al cobrar", "sí" a los hitos, "sí" a los particulares |
| v0.5 | Cliente = `empresa_id` con clave foránea a `empresas`; cantidades con 2 decimales; `iva_porcentaje`; un IVA por agrupación; `sustituye_id`; contrato con validaciones y `PresupuestoBloqueado`; simulador para el ERP | Adaptación al ERP real, con los cambios fáciles del lado de formación |
| Jorge (2026-11-19) | El modelo del grupo pasa a ser `Jorge_modelo.sql`, con precios a mano por línea. Se le piden cambios mínimos: IVA, unidad, cliente → `empresas`, `ref_erp` + `version`. La agrupación (con un solo IVA por agrupación) se construye en PHP | Trabajo en grupo: el usuario se adapta al modelo de Jorge. "Precios a mano: lo más simple y encaja con su modelo" |

### Descartado (no volver a proponer sin motivo nuevo)
- **Tabla muchos a muchos curso–curso:** sustituida por curso → módulos.
- **Presupuestos y facturas dentro de formación:** son del ERP.
- **Líneas "informativas" sin precio:** todas las líneas llevan precio.
- **Bandeja de salida, cola, reintentos e idempotencia:** innecesarios con una llamada síncrona en la misma transacción.
- **Escribir directamente en las tablas del ERP:** cualquier cambio suyo rompería formación. Solo se lee `empresas`.
- **Exigir `RuntimeException` al ERP:** basta cualquier excepción. Solo `PresupuestoBloqueado` tiene significado propio.

## 13. Glosario

| Término | Significado |
|---|---|
| Recurso | Perfil genérico de algo que cuesta dinero (docente, aula, material, servicio), con su unidad de cálculo y su coste |
| Receta | Qué recursos consume un módulo o curso, y en qué proporción (`modulo_recurso`, `curso_recurso`) |
| Formato | Forma de impartir un curso (intensivo, extensivo...), con su ritmo, su tarifa y su mínimo |
| Cotización | Cálculo in company para un cliente; el ERP la convierte en presupuesto (propuesta) |
| Inscripción | Compra directa de plazas en una convocatoria abierta; el ERP la convierte en pedido |
| Edición | Un grupo que se imparte. Cerrada = in company; abierta = convocatoria |
| Matrícula | Alumno con nombre y apellidos en una edición |
| Alumnos facturables | `GREATEST(alumnos, grupos × min_alumnos)` |
| Reparto (o prorrateo) | Repartir la tarifa entre los recursos en proporción a su coste |
| Residuo | Céntimo de redondeo que se aplica a la línea de menor cantidad |
| Agrupación | Concepto de la propuesta del ERP ("Curso > Módulo"); un solo IVA |
| Hito | Inicio, fin o cancelación de una edición cerrada, que el ERP usa para facturar |
| Snapshot | Las líneas mandadas son una copia; no se recalculan desde el catálogo |
| Doble de prueba | Pieza falsa que sustituye a una real: *fake* o *stub* sustituye a quien responde; *driver* (el simulador) sustituye a quien llama |

## 14. Cómo le gusta trabajar al usuario

- **Escribe en español.**
- **Primero el modelo relacional (SQL) y después las entidades.**
- **Quiere que se le planteen dudas y alternativas** antes de proponer el SQL, con una recomendación clara.
- **Decide rápido** y a veces responde con una sola palabra por pregunta ("Sí", "Al cobrar"); conviene numerar las preguntas.
- **Prefiere lo simple:** "lo más fácil", "por simplificar".
- **Pide que se prueben las cosas antes de darlas por buenas.** Todo se prueba en instancias desechables, nunca en sus datos de Laragon ni en el repositorio del ERP.
