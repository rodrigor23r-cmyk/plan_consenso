# Integración, líneas y precios, explicados

> Explicaciones del 2026-11-19, en lenguaje sencillo. Siguen a `EXPLICACION.md` (el modelo paso a paso) y usan el mismo ejemplo: curso **Backend** (Java + SQL + PRL), intensivo, **30 alumnos**, **2 grupos de 15**, tarifa **680 €/alumno**.
>
> Recuerda: el cálculo de líneas (el "motor de precios") **todavía no está programado**. En el `.sql` las líneas de ejemplo están calculadas a mano.

**Índice**

1. [Cómo hablan formación y el ERP: interfaz y eventos](#parte-1--cómo-hablan-formación-y-el-erp-interfaz-y-eventos)
2. [¿Se pueden convertir los eventos en métodos?](#parte-2--se-pueden-convertir-los-eventos-en-métodos)
3. [Del modelo de base de datos a las líneas del Documento](#parte-3--del-modelo-de-base-de-datos-a-las-líneas-del-documento)
4. [Precio de catálogo, tarifa y margen](#parte-4--precio-de-catálogo-tarifa-y-margen)
5. [Las cuatro formas de fijar el precio que se plantearon](#parte-5--las-cuatro-formas-de-fijar-el-precio-que-se-plantearon)

---

# Parte 1 · Cómo hablan formación y el ERP: interfaz y eventos

Pregunta de partida: *"La comunicación es principalmente por una interfaz que tiene como argumento un objeto PHP con la info de la propuesta, y con eventos se actualizan los datos. ¿Es así? ¿El objeto es el presupuesto o la edición?"*

Las afirmaciones van bien encaminadas, pero tienen tres imprecisiones.

## Vocabulario

| Término | Qué es, en sencillo |
|---|---|
| **Clase** | Una plantilla de código: define qué datos tiene algo y qué sabe hacer |
| **Objeto** | Una cosa concreta hecha a partir de una clase. `Documento` es la clase; "el documento de la cotización COT-2026-0001" es un objeto |
| **Método** | Una función que pertenece a una clase: algo que la clase "sabe hacer". Por ejemplo, `registrarPresupuesto()` |
| **Argumento** | El dato que le pasas a un método al llamarlo: `registrarPresupuesto($documento)` |
| **Interfaz** | Una lista de métodos que una clase **promete** tener, sin decir cómo funcionan por dentro. Es un contrato |
| **DTO** (*Data Transfer Object*) | Un objeto que solo sirve para **llevar datos** de un sitio a otro, sin lógica propia. `Documento`, `Linea` y `Cliente` son DTOs |
| **Evento** | Un aviso de que "ha pasado algo". Quien lo lanza no sabe quién lo escucha, ni le importa |
| **Listener** (oyente) | Una clase que se apunta a un evento y ejecuta código cuando ocurre |
| **Contenedor de servicios** | La pieza de Laravel que decide qué clase concreta entregar cuando alguien pide una interfaz. Se configura con `$this->app->bind(...)` |

**Una analogía para la interfaz: el enchufe de la pared.**
- El enchufe define la forma de la clavija: esa es la interfaz.
- Tu lámpara (tu módulo) solo necesita que la clavija encaje.
- Le da igual si la electricidad viene de una central solar o de una de gas (la clase de él).
- Si mañana cambian la central, la lámpara sigue funcionando.

## Afirmación 1: "Se comunican por una interfaz que tiene como argumento un objeto con la propuesta"

**Casi correcta, con dos matices.**

**Matiz 1: la interfaz no "tiene" un argumento; lo tienen sus métodos.** La interfaz `ServicioGeneral` tiene tres métodos, y no todos reciben ese objeto:

| Método | Qué recibe | Qué devuelve |
|---|---|---|
| `registrarPresupuesto(Documento $presupuesto)` | Un objeto `Documento` | Un texto: la referencia del ERP, por ejemplo `"PRE-2026-0457"` |
| `registrarPedido(Documento $pedido)` | Un objeto `Documento` | Un objeto `PedidoRegistrado`, con la referencia del pedido y el id de quien paga |
| `anular(string $refExterna, string $motivo)` | Dos textos: qué anular y por qué | Nada |

**También hay respuesta.** No solo mandas: el ERP te devuelve su referencia y tú la guardas en `cotizaciones.presupuesto_ref`.

**Matiz 2: el objeto no lleva "la propuesta".**
- La **propuesta** es lo que el ERP crea en sus tablas *a partir* de lo que tú le mandas.
- Lo que tú mandas es tu cálculo: las **líneas con precio** de una cotización o de una inscripción.

```
TU MÓDULO                                   ERP
cotización + líneas  ──► Documento ──►   propuesta + conceptos + partidas
       (lo tuyo)        (lo que viaja)          (lo suyo)
```

```
Documento
├── referencia     "COT-2026-0001"         ← tu código de cotización
├── version        1
├── cliente        Cliente (empresaId: 1)
├── lineas         [ Linea, Linea, Linea, ... ]
│     └── Linea: concepto, unidad, cantidad, precio, importe, IVA...
├── totalBase      "11100.00"
└── origen         "formacion"
```

## Afirmación 2: "Con eventos se actualizan los datos"

**Imprecisa.**
- Un evento **no actualiza nada por sí mismo**: solo avisa.
- Quien actualiza datos es el **listener** que escucha el aviso.
- Cada uno actualiza **solo sus propias tablas**.

**Como el timbre de una casa:** el cartero llama (evento) y eres tú quien decide abrir y recoger el paquete (listener). El cartero nunca entra en tu casa a dejar el paquete en tu mesa.

Hay eventos **en los dos sentidos**:

| Evento | Lo lanza | Lo escucha | Qué hace quien escucha (en sus propias tablas) |
|---|---|---|---|
| `PresupuestoAceptado` | ERP | Tu módulo | Pone la cotización como `aceptada` y **crea las ediciones** |
| `PresupuestoRechazado` | ERP | Tu módulo | Pone la cotización como `rechazada` |
| `PedidoPagado` | ERP | Tu módulo | Confirma las plazas de la inscripción |
| `EdicionIniciada` / `EdicionFinalizada` / `EdicionCancelada` | Tu módulo | ERP | Él emite las facturas de cada hito |

**¿Por qué dos mecanismos?**

| Situación | Mecanismo | Por qué |
|---|---|---|
| Necesitas una **respuesta** (su referencia) | Llamar a un método de la interfaz | Un método devuelve algo; un evento no |
| Alguien solo tiene que **enterarse** de algo | Evento | Quien avisa no necesita conocer a quien escucha: el ERP no sabe nada de tus clases, solo lanza el aviso |

## Afirmación 3: "¿El objeto es el presupuesto o la edición?"

**Ninguna de las dos cosas exactamente.** Hay que separar tres conceptos que se parecen:

| Concepto | Qué es | ¿Viaja al ERP? |
|---|---|---|
| **Curso** (`cursos`) | El producto del catálogo: "Desarrollo Backend" | **No.** Es solo tuyo |
| **Cotización** (`cotizaciones` + `lineas`) | Lo que le calculas a un cliente concreto: 30 alumnos, 22.200 € | **Sí: es lo que va dentro del `Documento`.** El ERP lo convierte en presupuesto |
| **Edición** (`ediciones`) | Un grupo que se imparte de verdad: fechas, docentes, aulas, alumnos | **No como objeto.** Solo viajan unos pocos datos para identificarla, dentro de los eventos de hitos |

Van en este orden en el tiempo:

```
1. CATÁLOGO   El curso existe en tu catálogo.                    (no viaja)
2. COTIZACIÓN Calculas para un cliente → Documento → ERP.         (viaja entera)
3. ACEPTACIÓN El ERP avisa: PresupuestoAceptado.                  (evento hacia ti)
4. EDICIONES  Tu módulo crea las ediciones (una por grupo).       (no viajan)
5. HITOS      La edición empieza o termina → EdicionFinalizada.   (evento hacia él)
```

**La edición no viaja entera** porque al ERP no le importa quién da la clase ni en qué aula. Solo necesita saber **qué facturar y cuándo**. El evento de hito lleva únicamente:

```
EdicionFinalizada
├── edicion          "CUR-BACK-2027-01"   ← qué grupo
├── referencia       "COT-2026-0001"      ← tu cotización
├── presupuestoRef   "PRE-2026-0457"      ← su presupuesto
├── grupo / grupos   1 de 2
└── fecha            "2027-01-29"
```

Los docentes, las aulas y los alumnos se quedan en tu módulo.

**Un caso aparte: la inscripción en un curso abierto.** El mismo objeto `Documento` sirve también para eso:
- lleva las plazas compradas en una edición abierta;
- se manda con `registrarPedido()`.

Es otro tipo de documento (un pedido, no un presupuesto) dentro del mismo tipo de objeto.

## Las afirmaciones, corregidas

> El módulo de formación se comunica con el ERP **llamando a los métodos de una interfaz** (`ServicioGeneral`).
>
> Los dos métodos principales reciben como argumento un **objeto `Documento`** con las **líneas calculadas** de una cotización (presupuesto in company) o de una inscripción (pedido en un curso abierto). El ERP **responde con su referencia**.
>
> Además, cada parte **avisa a la otra con eventos**: el ERP avisa de aceptaciones, rechazos y cobros, y formación avisa de los hitos de las ediciones. Al recibir un aviso, **cada uno actualiza sus propias tablas**.
>
> Lo que viaja es la **cotización**, no el curso del catálogo ni la edición. La edición solo se identifica dentro de los avisos de hitos.

---

# Parte 2 · ¿Se pueden convertir los eventos en métodos?

**Sí, en los dos sentidos:**

- **Hitos (formación → ERP):** bastaría con añadir métodos a `ServicioGeneral`, por ejemplo `edicionFinalizada(...)`. Es un cambio sencillo.
- **Avisos del ERP (ERP → formación):**
  - Formación tendría que ofrecer **su propia interfaz** (por ejemplo, `ReceptorFormacion`) y el ERP llamaría a sus métodos.
  - Así el ERP quedaría atado a formación.
  - Con eventos, en cambio, solo anuncia "presupuesto aceptado", sin saber quién escucha. Es lo que le conviene, porque el mismo aviso le sirve para auditorías o catering.

| | Método | Evento |
|---|---|---|
| Devuelve una respuesta | Sí | No |
| Quien avisa conoce a quien escucha | Sí | No |
| Puede haber varios que escuchen | No | Sí |
| Si falla quien escucha | El error llega a quien llamó | Igual, porque nuestros listeners son síncronos |

**Regla:** se usa un **método cuando necesitas una respuesta** y un **evento cuando solo hay que avisar**.

**¿Dónde va "empieza" o "termina"?**
- Va en el **nombre de la clase** del evento.
- Hay tres clases distintas: `EdicionIniciada`, `EdicionFinalizada` y `EdicionCancelada`.
- Las tres comparten los mismos campos, porque heredan de `AvisoEdicion`.

Si se pasaran a métodos, ese dato iría en el nombre del método (tres métodos) o en un campo como `hito: 'inicio' | 'fin' | 'cancelacion'`.

---

# Parte 3 · Del modelo de base de datos a las líneas del Documento

## 3.0 El mapa del viaje

```
 CATÁLOGO                 COTIZACIÓN              TABLA lineas               VISTA                    PHP
 (la receta)              (la foto)               (el cálculo)               v_lineas_contrato        (el contrato)
 ─────────────            ─────────────           ─────────────              ─────────────            ─────────────
 curso_modulo      ─┐     alumnos = 30            cantidad                   quita los costes  ──►    new Linea(...)
 modulo_recurso     ├──►  grupos  = 2      ──►    precio_unitario     ──►                      ──►    new Documento(...)
 curso_recurso      │     dias    = 15            importe                                             registrarPresupuesto()
 recursos          ─┘     precio_alumno = 680     iva + agrupación
                                                  coste (interno)
```

1. **Recoger la receta:** qué recursos hacen falta.
2. **Congelar los números** en la cotización: alumnos, grupos, días y tarifa.
3. **Calcular la cantidad** de cada recurso.
4. **Calcular el precio**, repartiendo la tarifa.
5. **Empaquetar:** de la tabla al objeto PHP `Documento`.

## 3.1 El destino: qué es una `Linea` y qué es el `Documento`

**`Linea`**: una fila del presupuesto que verá el ERP.

| Campo | Ejemplo | Qué es |
|---|---|---|
| `ref` | `"COT-2026-0003/1"` | Identificador de la línea, para que el ERP pueda citarla en una factura parcial |
| `agrupacion` | `["Curso Desarrollo Backend (intensivo)", "Módulo: Programación en Java"]` | En qué "carpeta" va la línea |
| `concepto` | `"Docente Java senior"` | El texto de la línea |
| `unidad` | `"hora"` | En qué se mide la cantidad |
| `cantidad` | `"120.00"` | Cuántas unidades (2 decimales como mucho) |
| `precioUnitario` | `"61.7350"` | Precio de una unidad (4 decimales) |
| `importe` | `"7408.20"` | cantidad × precio, redondeado a céntimos |
| `iva` / `porcentajeIva` | `"EXENTO_FORM"` / `"0.00"` | El IVA: el código y el porcentaje |

**`Documento`**: la "carpeta" entera. Contiene:
- `referencia` (COT-2026-0003) y `version`;
- `cliente`;
- la lista de `lineas`;
- `totalBase`: la suma de los importes;
- `refExterna`: la referencia del ERP, solo cuando es una versión nueva.

**Todo es texto (`string`), incluido el dinero.** Un `float` puede guardar 0,1 como 0,1000000000000000055…, y en dinero eso acaba en céntimos perdidos. El texto `"7408.20"` es exacto.

## 3.2 Paso 1: recoger la receta

Cada recurso que aparece en una receta se convierte en **una línea**. La receta está repartida en dos tablas:

- **`modulo_recurso`:** lo que consume cada módulo. Se llega a ella a través de `curso_modulo`, que dice qué módulos tiene el curso.
- **`curso_recurso`:** lo que consume el curso entero, sin ser de ningún módulo, como la conserjería o el coffee break.

En SQL sería algo así. Un **JOIN** une filas de tablas distintas que comparten un id:

```sql
-- Recursos de los módulos del curso
SELECT cm.orden, m.nombre AS modulo, r.*, mr.factor, mr.horas, mr.facturar_aparte
FROM curso_modulo cm
JOIN modulos m         ON m.id = cm.modulo_id
JOIN modulo_recurso mr ON mr.modulo_id = m.id
JOIN recursos r        ON r.id = mr.recurso_id
WHERE cm.curso_id = :curso
-- … y aparte, los de curso_recurso (sin módulo)
```

Para el Backend salen **11 filas**, que serán 11 líneas:

| Origen | Recursos |
|---|---|
| Módulo Java | Docente Java, aula informática, manual Java |
| Módulo SQL | Docente BBDD, aula informática, licencia BBDD |
| Módulo PRL | Docente PRL, aula estándar, manual PRL |
| Curso | Conserjería, coffee break (`facturar_aparte`) |

De cada fila ya sale **directamente** parte de la línea:
- `concepto` ← `recursos.nombre`
- `unidad` ← `recursos.unidad_calculo`

## 3.3 Paso 2: la cotización congela los números

Para calcular hacen falta cinco números. Salen de la **cotización**, no del catálogo:

| Símbolo | Valor | Columna |
|---|---|---|
| A (alumnos) | 30 | `cotizaciones.alumnos` |
| G (grupos) | 2 | `cotizaciones.grupos` (= CEIL(30/15)) |
| h (horas) | 60, 40 o 20 según el módulo; 120 el curso | `modulos.horas`; la del curso se copia en `cotizaciones.horas` |
| d (días) | 15 | `cotizaciones.dias` (= CEIL(120/8)) |
| Tarifa | 680 €/alumno | `cotizaciones.precio_alumno` (**copiada** de `curso_formatos`) |

**¿Por qué se copian en vez de leerlos del catálogo?** Es el principio de **snapshot** ("foto"). Si mañana subes la tarifa a 700 €, este presupuesto, que el cliente ya tiene, no debe cambiar. La cotización guarda la foto de ese momento.

## 3.4 Paso 3: la cantidad (`unidad_calculo`)

`unidad_calculo` es la "instrucción" que dice **cómo se cuenta** cada recurso. El `factor` (f) de la receta multiplica: 2 manuales por alumno serían f = 2.

| Unidad | Fórmula | Línea del ejemplo | Cantidad |
|---|---|---|---|
| `hora` | h × G × f | Docente Java (60 h, 2 grupos) | 60 × 2 = **120** |
| `alumno` | A × f | Manual Java | **30** |
| `grupo` | G × f | Licencia BBDD (una por aula) | **2** |
| `dia` | d × G × f | Conserjería (curso: 15 días) | 15 × 2 = **30** |
| `alumno_dia` | A × d × f | Coffee break | 30 × 15 = **450** |
| `alumno_hora` | A × h × f | Plataforma e-learning | (no hay en el ejemplo) |
| `ud` | f | Importe fijo | (no hay en el ejemplo) |

- **Horas y días que se usan:**
  - un recurso **del curso** usa las horas y los días del curso;
  - uno **de un módulo** usa los del módulo;
  - los días de un módulo se reparten en proporción a sus horas: Java = ROUND(15 × 60/120, 2) = **7,5 días**.
- **Horas propias:** si la receta trae `horas` (un recurso que se usa menos horas que el módulo), esas sustituyen a h.
- **Redondeo:** la cantidad se redondea a **2 decimales**, porque así la guarda el ERP.

## 3.5 Paso 4: el precio (el reparto de la tarifa)

Es la idea más importante. **No vendes recursos, vendes plazas a 680 €**. Pero el ERP necesita que cada línea tenga precio. La solución es **repartir la tarifa entre las líneas en proporción a lo que cuesta cada una**.

*Analogía:* cinco amigos compran juntos un regalo de 100 € y cada uno pone según lo que gana. Aquí, cada recurso "pone" según su coste.

1. **Lo que hay que repartir:** 30 alumnos × 680 € = **20.400 €**.
2. **Lo que cuesta todo lo incluido:**
   - el coste unitario sale de `recursos.coste_unitario`;
   - el coffee break no cuenta, porque va aparte;
   - total: 45 × 120 + 12 × 120 + … = **14.870 €**.
3. **El coeficiente** k = 20.400 / 14.870 = **1,371890**. Quiere decir: "por cada euro de coste, cobro 1,37 €".
4. **Cada línea:**
   ```
   precio_unitario = ROUND(coste_unitario × k, 4)     →  45 × 1,371890 = 61,7350
   importe         = ROUND(cantidad × precio, 2)      →  120 × 61,7350 = 7.408,20
   ```
5. **Residuo de redondeo:**
   - al redondear línea a línea, la suma puede quedarse a ±1 céntimo de 20.400,00;
   - ese céntimo se corrige en **la línea de menor cantidad**, y se recalcula su precio;
   - ejemplo real de COT-2026-0002: los importes sumaban 600,01, así que el manual pasó de 21,18 a 21,17.

**Resultado:**
- todas las líneas tienen **el mismo margen** (37 % sobre el coste);
- la suma cuadra **al céntimo** con la tarifa.

**El coste no se pierde.** Se guarda en la misma tabla `lineas` (`coste_unitario`, `coste_total`) para que la vista `v_cotizacion_margen` te diga cuánto ganas. **Pero nunca sale hacia el ERP** (apartado 3.8).

## 3.6 Los cuatro tipos de línea

No todas las líneas se calculan igual. La columna `lineas.tipo` lo indica:

| Tipo | Cuándo | Precio | IVA |
|---|---|---|---|
| `recurso` | Lo incluido en la tarifa | Su parte del reparto (3.5) | El del curso (`cursos.tipo_iva_id`) |
| `aparte` | `facturar_aparte = TRUE` (coffee break) | Su propio PVP: `recursos.precio_unitario` = 4,0000 | El suyo (`recursos.tipo_iva_id`): REDUCIDO 10 % |
| `minimo` | In company con pocos alumnos | `precio_alumno` × alumnos que faltan hasta el mínimo | El del curso |
| `plaza` | Inscripción en una convocatoria abierta | El precio de la plaza, repartido entre los módulos | El del curso |

**Ejemplo de `minimo` (COT-2026-0002):** PRL para 5 alumnos con un mínimo de 8.
- Se reparten 5 × 120 = 600 € entre los recursos.
- Se añade una línea "Plazas hasta el mínimo": 3 × 120 = **360 €**.
- Total: 960 € = 8 × 120.

**Ejemplo de `plaza` (INS-2026-0001):** una inscripción no tiene receta propia.
- El precio de la plaza se reparte **entre los módulos** del curso, con una línea por módulo.
- Se usa el mismo algoritmo de reparto.
- PRL tiene un solo módulo, así que sale una única línea de 120 €.

## 3.7 Agrupación e IVA

La `agrupacion` es la "carpeta" de cada línea. Es un texto con niveles separados por ` > `, construido con los nombres del catálogo:

| Línea | Agrupación |
|---|---|
| De un módulo | `Curso Desarrollo Backend (intensivo) > Módulo: Programación en Java` |
| Del curso (conserjería, mínimo) | `Curso Desarrollo Backend (intensivo)` |
| Aparte | `Curso Desarrollo Backend (intensivo) > Servicios aparte` |
| Plaza de una abierta | `Curso PRL (20 h) · CUR-PRL-2027-03` |

En el ERP:
- cada agrupación será un **concepto** de su propuesta (`conceptos_propuesta`);
- cada línea será una **partida** (`partidas_concepto_propuesta`).

**Regla: un solo IVA por agrupación.**
- El ERP factura por conceptos, y un concepto con dos IVA distintos no se puede facturar limpio.
- Por eso el coffee break, al 10 %, no va dentro del curso, que está exento: tiene su propia carpeta, "Servicios aparte".

**El IVA viaja copiado.** El ERP no tiene tabla de IVA, así que cada línea lleva el código **y** el porcentaje (`lineas.iva_codigo` e `iva_porcentaje`, copiados de `tipos_iva` al calcular).

## 3.8 Paso 5: de la tabla al objeto PHP

### La vista `v_lineas_contrato`: la aduana

La tabla `lineas` tiene columnas que **no deben salir**:
- los costes: `coste_unitario` y `coste_total`;
- las claves internas: `modulo_id` y `recurso_id`.

La vista `v_lineas_contrato` es una "consulta guardada con nombre" que solo expone lo que el contrato necesita. Funciona como una aduana: lo que no está en la vista no puede salir por error.

### Columna → campo

| `Linea` (PHP) | ← `v_lineas_contrato` (SQL) |
|---|---|
| `ref` | `referencia` + `"/"` + `orden` |
| `agrupacion` | `agrupacion` partida por `" > "` (de texto a array) |
| `concepto`, `unidad`, `cantidad` | iguales |
| `precioUnitario` | `precio_unitario` |
| `importe` | `importe`, una **columna generada**: la base de datos calcula sola `ROUND(cantidad × precio, 2)` |
| `iva`, `porcentajeIva` | `iva_codigo`, `iva_porcentaje` |

| `Documento` (PHP) | ← |
|---|---|
| `referencia`, `version` | `cotizaciones.codigo`, `cotizaciones.version` |
| `cliente` | `Cliente::existente(cotizaciones.empresa_id)` |
| `totalBase` | `SUM(importe)` de sus líneas |
| `refExterna` | `cotizaciones.presupuesto_ref`, solo si es una versión nueva |

### En código

Es un boceto en Laravel. Ya existe algo muy parecido en `herramientas/plantillas_desde_bd.php`.

```php
$filas = DB::table('v_lineas_contrato')
    ->where('referencia', $cotizacion->codigo)
    ->orderBy('orden')->get();

$lineas = $filas->map(fn ($f) => new Linea(
    ref:            "{$f->referencia}/{$f->orden}",
    agrupacion:     explode(' > ', $f->agrupacion),
    concepto:       $f->concepto,
    unidad:         $f->unidad,
    cantidad:       $f->cantidad,          // MariaDB devuelve DECIMAL como texto: "120.00"
    precioUnitario: $f->precio_unitario,   // "61.7350"
    importe:        $f->importe,           // "7408.20"
    iva:            $f->iva_codigo,
    porcentajeIva:  $f->iva_porcentaje,
))->all();

$documento = new Documento(
    referencia: $cotizacion->codigo,
    version:    $cotizacion->version,
    cliente:    Cliente::existente($cotizacion->empresa_id),
    lineas:     $lineas,
    totalBase:  /* SUM(importe) con SQL, como texto */,
    refExterna: $cotizacion->version > 1 ? $cotizacion->presupuesto_ref : null,
);

$ref = $erp->registrarPresupuesto($documento);   // → "PRE-2026-0460"
```

**El último control.** Al hacer `new Linea(...)` y `new Documento(...)`, los constructores **validan**:
- los formatos: 2 decimales en la cantidad, 4 en el precio;
- un solo IVA por agrupación;
- que la suma de los importes sea igual a `totalBase`, comparando en céntimos enteros.

Si algo está mal, el objeto **no llega a existir** (lanza una excepción) y no se manda nada al ERP. Después, `json_encode($documento)` se guarda en `envios.payload` como registro.

## 3.9 Resumen

| Dato de la línea | Sale de | Cómo |
|---|---|---|
| Qué líneas hay | `curso_modulo` → `modulo_recurso` + `curso_recurso` | Una por recurso de la receta (más el mínimo o las plazas) |
| `concepto`, `unidad` | `recursos` | Copia directa |
| `cantidad` | `unidad_calculo` + A, G, h, d de la cotización | Fórmula de 3.4 |
| `precioUnitario` | `recursos.coste_unitario` × k (o el PVP si va aparte) | Reparto de la tarifa (3.5) |
| `importe` | cantidad × precio | Columna generada |
| `iva` | `cursos.tipo_iva_id` o `recursos.tipo_iva_id` | Copiado de `tipos_iva` |
| `agrupacion` | Nombres de curso, formato y módulo | Texto con ` > ` |
| Costes y margen | `lineas.coste_*` | **Se quedan en casa:** la vista no los deja salir |

En resumen:
- **el catálogo** dice QUÉ se necesita;
- **la cotización** dice CUÁNTO: alumnos, grupos, días y tarifa;
- **el motor** calcula las cantidades y reparte la tarifa en la tabla `lineas`;
- **la vista** quita lo interno;
- **los DTOs** comprueban que todo cuadra antes de llamar al ERP.

---

# Parte 4 · Precio de catálogo, tarifa y margen

## 4.1 ¿`recursos.precio_unitario` se calcula?

**No, se escribe a mano en el catálogo.** Solo se rellena en los recursos que alguna vez se cobran aparte. En los demás queda vacío (`NULL`).

Lo confuso es que **hay dos columnas que se llaman igual**:

| Columna | Qué es | Quién la pone |
|---|---|---|
| `recursos.precio_unitario` | El PVP de catálogo de un recurso que se vende aparte | **Tú, a mano** |
| `lineas.precio_unitario` | El precio de cada línea de una cotización concreta | **El cálculo** |

Ejemplo:

| Recurso | `coste_unitario` | `precio_unitario` | IVA |
|---|---|---|---|
| DOC-JAVA (docente Java) | 45 € | `NULL` | `NULL` |
| SRV-COFFEE (coffee break) | 2,50 € | **4,00 €** | REDUCIDO |

Al cotizar el Backend con 30 alumnos:
- **Docente Java:** va dentro de la tarifa. Su `lineas.precio_unitario` se **calcula**: 45 × k = 61,7350.
- **Coffee break:** en `curso_recurso` lleva `facturar_aparte = TRUE`. Su línea **copia** los 4,00 € del catálogo: 450 × 4,0000 = 1.800 €. La tarifa y el k no le afectan.

**Qué decide cada cosa:**
- que un recurso se cobre aparte se decide en la **receta** (`facturar_aparte`);
- su precio de venta está en el **recurso**.

Si marcas `facturar_aparte` en un recurso sin `precio_unitario`, el cálculo tendrá que dar error. Esa regla irá en la aplicación, porque un CHECK de SQL no puede mirar en otra tabla.

## 4.2 ¿Hay catálogo de tarifas? ¿De dónde salen los 680 €?

**Sí lo hay: es `curso_formatos`.** Cada curso tiene un precio por alumno para cada formato:

| Curso | Formato | `precio_alumno` | `min_alumnos` |
|---|---|---|---|
| Backend | Intensivo | 680 € | 11 |
| Backend | Extensivo | 720 € | 12 |

**Los 680 € no se calculan: los decide quien fija los precios.** En el ejemplo son un número inventado para los datos de prueba.

**El papel del coste:**
- el coste **no fija la tarifa**: solo sirve para **repartirla** entre las líneas, porque el ERP necesita un precio en cada una;
- el 37 % de margen no es algo que pongas tú: **sale como resultado** del cálculo.

## 4.3 ¿No sería mejor al revés: coste × margen?

Las dos formas existen y tienen nombre:

| | Precio de tarifa (lo actual) | Coste más margen (*cost-plus*) |
|---|---|---|
| Lo que decides | El precio por alumno | El % de margen |
| Lo que sale del cálculo | El margen | El precio |
| El cliente ve | Un precio fijo por alumno, fácil de comparar | Un precio que cambia según el caso |
| Encaja en convocatorias abiertas | Sí: la plaza tiene un precio fijo | No: no sabes cuántos se apuntarán |

El problema del *cost-plus* aparece con los números del Backend. La mayoría del coste es **por grupo**, no por alumno:

```
coste = 6.970 € por grupo (docentes, aulas, licencia, conserjería) + 31 € por alumno (manuales)
```

| Alumnos | Grupos | Coste | *Cost-plus* 37 % | Con la tarifa (680 € y mínimo 11 por grupo) |
|---|---|---|---|---|
| 15 | 1 | 7.435 € | 10.186 € | 10.200 € |
| **16** | **2** | **14.436 €** | **19.777 €** | 22 facturables × 680 = **14.960 €** |
| 30 | 2 | 14.870 € | 20.372 € | 20.400 € |

Con *cost-plus*, el alumno número 16 sube el presupuesto en **unos 9.600 €**. Ningún cliente lo entiende. La tarifa por alumno, con un mínimo por grupo, suaviza ese salto.

**Recomendación: usar las dos cosas, cada una en su momento.**
- **Para FIJAR la tarifa del catálogo:** mira el coste. Con el grupo lleno, el coste por alumno es 7.435 / 15 = 496 €. Con 37 % sobre el coste salen unos 680 €.
- **Para COTIZAR:** usa la tarifa fija.

**Lo que falta: una vista que avise si una tarifa no cubre el coste.**
- Ejemplo: con 11 alumnos (el mínimo), el coste es 7.311 € y la venta 7.480 €. Solo se ganan 169 €.
- Está pendiente de decidir.

**Ojo con la palabra "margen":** 37 % **sobre el coste** es lo mismo que 27 % **sobre la venta**. Conviene decidir cuál de los dos usa la consultora.

## 4.4 ¿Un alumno más suma 680 € al presupuesto?

**Al total, sí, casi siempre,** porque el total es `alumnos_facturables × 680` más lo que va aparte. Hay excepciones:
- **Por debajo del mínimo, suma 0 €.** En PRL, con un mínimo de 8, pasar de 5 a 6 alumnos deja el total en 960 €: el alumno "rellena" la línea de mínimo.
- **Lo que va aparte también suma.** Un alumno más son 15 coffee breaks: +60 €.

**Lo que NO es cierto es el coste.** Un alumno más cuesta solo 31 € (los manuales), salvo que obligue a abrir otro grupo. Entonces cuesta 7.001 €.

**Efecto secundario del reparto:** cuando cambia el número de alumnos, **cambian los precios de todas las líneas**, porque cambia k.

| Alumnos | Docente Java, €/hora en la línea |
|---|---|
| 15 | 61,74 € |
| 16 (2 grupos) | **33,92 €**, por debajo del coste de 45 €. El dinero que falta va en la línea de mínimo |

**Qué puede notar el cliente:**
- Si compara dos versiones línea a línea, puede preguntar "¿por qué la hora de docente vale ahora la mitad?".
- Lo que vea el cliente lo decide el ERP. Lo normal es que muestre el total de cada concepto (los módulos), no cada partida, y entonces no se nota.
- Está recogido en `CONTEXTO.md` (4.3) como "consecuencia conocida".

---

# Parte 5 · Las cuatro formas de fijar el precio que se plantearon

En la primera versión del modelo (v0.1) la pregunta fue:

> *"¿Cómo se fija el precio: suma de los precios de cada recurso, tarifa por alumno, €/alumno·hora o precio cerrado por grupo? ¿Cambia según el cliente?"*

**Cómo se resolvió:**
- Como aún no se sabía, en la v0.1 el modo era **configurable por curso**, con una columna `cursos.modo_precio` de cuatro valores.
- La respuesta fue "tarifa por alumno, no cambia según el cliente; puede que me arrepienta".
- En la v0.2 la columna desapareció y quedó solo ese modo.

## 5.1 Las cuatro opciones

Cada una responde de forma distinta a **"¿cuánto cobro en total?"**:

| Modo | Fórmula | Qué se fija en el catálogo |
|---|---|---|
| **Escandallo** | Σ (cantidad × PVP de cada recurso) | Un precio de venta para **cada recurso** (docente 60 €/h, aula 16 €/h…) |
| **Por alumno** ✅ (el actual) | alumnos × tarifa | Un precio por alumno del curso: 680 € |
| **Por alumno·hora** | alumnos × horas × tarifa | Un precio por alumno y hora: 5,67 € |
| **Cerrado por grupo** | grupos × precio del grupo | Un precio por grupo: 10.200 € por grupo de hasta 15 |

- **Escandallo:**
  - es el "coste × margen": el PVP de cada recurso sería su coste por 1,37;
  - no hace falta repartir nada, porque cada línea ya tiene su precio.
- **Por alumno·hora:**
  - en el Backend sale igual que por alumno (5,67 × 120 h = 680 €);
  - solo cambia algo cuando varían las horas, por ejemplo si un cliente pide una versión de 100 h;
  - la formación bonificada (FUNDAE) se calcula por participante y hora, así que a veces conviene hablar en esas unidades.
- **Cerrado:** el típico in company, del tipo "el curso para tu grupo cuesta X, venga quien venga".

## 5.2 Las cuatro con los números del Backend

El coste del Backend intensivo es **6.970 € por grupo + 31 € por alumno**. Esto es lo que se cobraría con cada modo:

| Alumnos | Coste | Escandallo (coste × 1,37) | Por alumno, sin mínimo | **Por alumno con mínimo de 11 (lo actual)** | Cerrado (10.200 €/grupo) |
|---|---|---|---|---|---|
| 8 | 7.218 | 9.889 | 5.440 ❌ pérdida | **7.480** | 10.200 |
| 15 | 7.435 | 10.186 | 10.200 | **10.200** | 10.200 |
| 16 | 14.436 | 19.777 | 10.880 ❌ pérdida | **14.960** | 20.400 |
| 30 | 14.870 | 20.372 | 20.400 | **20.400** | 20.400 |

Lo que enseña la tabla:
- **Escandallo y cerrado siguen al coste.** El margen está siempre protegido, pero el precio da **saltos** cuando se abre un grupo nuevo, y el cliente lo nota.
- **Por alumno, a secas,** es el más fácil de entender para el cliente, pero **pierde dinero con grupos poco llenos**.
- **Lo actual es un híbrido:**
  - es "por alumno", pero el mínimo de 11 por grupo funciona como un precio cerrado de grupo en pequeño (11 × 680 = 7.480 €);
  - por debajo del mínimo se comporta como "cerrado"; por encima, como "por alumno";
  - por eso se añadió el mínimo cuando se eligió la tarifa por alumno.

## 5.3 La otra pregunta: ¿cambia según el cliente?

Es una cuestión independiente del modo: tarifas o descuentos distintos según el cliente. La respuesta fue que no. Si cambia, bastaría con una tabla de tarifas o descuentos por cliente que modifique `precio_alumno` al cotizar.

## 5.4 Si un día hay que cambiar, ¿cuánto cuesta?

Poco. Con cualquier modo, el resto del modelo sirve igual:
- **el reparto (k) funciona con cualquier total:** solo cambia el primer paso, el de "cuánto hay que repartir";
- **lo ya enviado no se toca,** porque las líneas son copias.

Para volver a tener los cuatro modos, habría que:
1. añadir `modo_precio` (y el precio de grupo o por hora) en `curso_formatos`;
2. cambiar el primer paso del cálculo;
3. en modo escandallo, usar el PVP de cada recurso en lugar de repartir.

Una combinación habitual en consultoras es **cerrado por grupo para in company** y **por plaza para las convocatorias abiertas**.

---

## Decisiones pendientes que salen de estas explicaciones

1. ¿Se mantiene la **tarifa de catálogo** (recomendado) o se pasa a coste más margen?
2. ¿Se crea una **vista que avise** cuando una tarifa no cubre el coste en el mínimo?
3. ¿El margen de la consultora se mide **sobre el coste o sobre la venta**?
4. ¿Interesa **cerrado por grupo** para in company?
