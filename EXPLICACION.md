# El modelo paso a paso, con un ejemplo

> Recorrido completo por `modelo_presupuestos.sql` (v0.5), en el mismo orden que sigue un curso real: del catálogo a los alumnos matriculados. El diagrama de DBeaver se genera a partir de las claves foráneas de ese script, así que sus cajas y líneas son las que aparecen aquí.
>
> Las cifras están calculadas con las fórmulas del modelo (2026-11-18).

**El ejemplo:** curso **Backend** (Java + SQL + PRL), formato **intensivo**, **30 alumnos**, **máximo 15 por aula**, **un centro**, para el cliente "Cliente Demo Uno SL".

## Las cuatro zonas del diagrama

```
 MAESTROS          CATÁLOGO                         COMERCIAL                  EJECUCIÓN
 tipos_iva ──┐     recursos ─┬─ modulo_recurso ─ modulos ─┐                     docentes ─ docente_recurso
 empresas ─┐ │               └─ curso_recurso ──────────┐ │                     aulas
           │ │                  curso_modulo ───────────┼─┤
           │ └───────────── cursos ─ curso_formatos     │ │
           └──────────────────────────────── cotizaciones ─ lineas ─ envios
                                                   └──────────── ediciones ─ edicion_modulos
                                                                     └─ matriculas ─ alumnos
                                                                     └─ inscripciones (solo abiertas)
```

| Zona | Qué contiene | Cuándo se rellena |
|---|---|---|
| Maestros | IVA y clientes | Una vez |
| Catálogo | Qué se vende y qué cuesta impartirlo | Antes de que llegue ningún cliente |
| Comercial | Lo que se le calcula y se le manda a un cliente | Cuando un cliente pide un curso |
| Ejecución | Grupos, docentes, aulas y alumnos reales | Cuando el cliente acepta |

---

## Paso 1 · Maestros: `tipos_iva` y `empresas`

| Tabla | Filas del ejemplo | Para qué |
|---|---|---|
| `tipos_iva` | `EXENTO_FORM` 0 %, `GENERAL` 21 %, `REDUCIDO` 10 % | El IVA de cada línea. Los porcentajes son ilustrativos: hay que confirmarlos con la asesoría |
| `empresas` | 1 · Cliente Demo Uno SL | **El cliente.** Es la tabla del ERP; el script crea una versión mínima para trabajar en local. Un particular también es una fila de esta tabla |

## Paso 2 · `recursos`: qué cuesta dinero

Son perfiles genéricos ("Docente Java senior"), no personas. Cada uno responde a tres preguntas: qué es, cómo se cuenta y cuánto cuesta una unidad. Es como el escandallo de una cocina: la receta dice "200 g de harina", no qué paquete de la despensa.

| Código | Nombre | Se cuenta por | Coste |
|---|---|---|---|
| DOC-JAVA | Docente Java senior | hora | 45 € |
| DOC-BBDD | Docente bases de datos | hora | 40 € |
| DOC-PRL | Técnico superior PRL | hora | 35 € |
| ESP-INF | Aula informática (15 puestos) | hora | 12 € |
| ESP-STD | Aula estándar | hora | 6 € |
| MAT-JAVA | Manual Java | alumno | 25 € |
| MAT-LIC | Licencia servidor BBDD | grupo | 200 € |
| MAT-PRL | Manual PRL | alumno | 6 € |
| SRV-CENTRO | Apertura y conserjería del centro | día | 30 € |
| SRV-COFFEE | Coffee break | alumno·día | 2,50 € de coste (se vende a 4 € con IVA reducido) |

## Paso 3 · `modulos` y su receta (`modulo_recurso`)

En el diagrama, `modulos` y `recursos` no se unen directamente: pasan por `modulo_recurso`, que dice lo que consume cada módulo.

| Módulo | Horas | Receta |
|---|---|---|
| MOD-JAVA · Programación en Java | 60 | DOC-JAVA + ESP-INF + MAT-JAVA |
| MOD-SQL · Bases de datos SQL | 40 | DOC-BBDD + ESP-INF + MAT-LIC |
| MOD-PRL · Prevención de riesgos laborales | 20 | DOC-PRL + ESP-STD + MAT-PRL |

El aula informática aparece en dos recetas: **un mismo recurso sirve a varios módulos**.

## Paso 4 · El curso: `cursos`, `curso_modulo`, `curso_recurso` y `curso_formatos`

**`cursos`:**

| Código | Nombre | Máx. alumnos por grupo | IVA |
|---|---|---|---|
| CUR-BACK | Desarrollo Backend | **15** | EXENTO_FORM |

El "máximo 15 por aula" está aquí, en `max_alumnos_grupo`. Coincide con el aula de 15 puestos.

**`curso_modulo`** (el curso se compone de los módulos, en este orden):

| Orden | Módulo |
|---|---|
| 1 | Java |
| 2 | SQL |
| 3 | PRL |

Las horas del curso no se guardan: se calculan sumando las de sus módulos (60 + 40 + 20 = 120). Un módulo que se venda suelto es un curso de un solo módulo.

**`curso_recurso`** (lo que consume el curso entero, no un módulo):

| Recurso | Cómo se cobra |
|---|---|
| SRV-CENTRO (conserjería) | Dentro de la tarifa |
| SRV-COFFEE (coffee break) | `facturar_aparte = TRUE`: línea propia con su precio y su IVA |

**`curso_formatos`** (cómo se imparte y a qué precio):

| Formato | Horas al día | Tarifa por alumno | Mínimo de alumnos |
|---|---|---|---|
| INT · Intensivo | 8 | 680 € | 11 |
| EXT · Extensivo | 4 | 720 € | 12 |

Con esto termina el **catálogo**.

## Paso 5 · `cotizaciones`: llega el cliente

El cliente pide el Backend intensivo para 30 alumnos. La cotización enlaza con `empresas`, `cursos` y `curso_formatos`, y **copia** los datos del catálogo en ese momento:

| Campo | Valor | De dónde sale |
|---|---|---|
| `codigo` | COT-2026-0003 | Tu numeración |
| `empresa_id` | 1 | El cliente |
| `curso_id` · `curso_formato_id` | Backend · Intensivo | |
| `alumnos` | 30 | Lo que pide el cliente |
| `grupos` | **2** | CEIL(30 / 15) |
| `horas` | 120 | 60 + 40 + 20 |
| `horas_dia` | 8 | Del formato |
| `dias` | **15** | CEIL(120 / 8) |
| `precio_alumno` | 680 € | Del formato, **copiado**: si mañana cambia la tarifa, esta cotización no cambia |
| `min_alumnos` | 11 | Del formato (por grupo) |
| `alumnos_facturables` | **30** | Columna calculada: GREATEST(30, 2 × 11 = 22) |
| `estado` | borrador | |

Como 30 supera el mínimo de 22, se factura a los 30 y **no hay línea de mínimo**. Si fueran, por ejemplo, 18 alumnos en 2 grupos, se facturarían 22, y los 4 que faltan irían en una línea propia de tipo `minimo`.

## Paso 6 · `lineas`: el cálculo

Cada recurso de las recetas se convierte en una línea:

1. **Cantidad**, según cómo se cuenta: por hora = horas × grupos; por alumno = alumnos; por grupo = grupos; por día = días × grupos.
2. **Reparto de la tarifa:** la tarifa es 30 × 680 = **20.400 €** y el coste incluido 14.870 €. El coeficiente es k = 20.400 / 14.870 = 1,371890.
3. **Precio de cada línea:** coste unitario × k, con 4 decimales. Importe = cantidad × precio, con 2 decimales.

| # | Agrupación | Concepto | Unidad | Cantidad | Precio | Importe | Coste |
|---|---|---|---|---|---|---|---|
| 1 | Backend > Java | Docencia Java | hora | 120 (60 × 2) | 61,7350 | 7.408,20 | 5.400 |
| 2 | Backend > Java | Aula informática | hora | 120 | 16,4627 | 1.975,52 | 1.440 |
| 3 | Backend > Java | Manual Java | alumno | 30 | 34,2972 | 1.028,92 | 750 |
| 4 | Backend > SQL | Docencia BBDD | hora | 80 (40 × 2) | 54,8756 | 4.390,05 | 3.200 |
| 5 | Backend > SQL | Aula informática | hora | 80 | 16,4627 | 1.317,02 | 960 |
| 6 | Backend > SQL | Licencia BBDD | grupo | **2** | 274,3779 | 548,76 | 400 |
| 7 | Backend > PRL | Docencia PRL | hora | 40 (20 × 2) | 48,0161 | 1.920,64 | 1.400 |
| 8 | Backend > PRL | Aula estándar | hora | 40 | 8,2313 | 329,25 | 240 |
| 9 | Backend > PRL | Manual PRL | alumno | 30 | 8,2313 | 246,94 | 180 |
| 10 | Backend | Conserjería | día | **30** (15 × 2) | 41,1567 | 1.234,70 | 900 |
| | | **Tarifa repartida** | | | | **20.400,00** | 14.870 |
| 11 | Backend > Servicios aparte | Coffee break | alumno·día | 450 (30 × 15) | 4,0000 | 1.800,00 (IVA 10 %) | 1.125 |
| | | **Total** | | | | **22.200,00** | **15.995** |

- **Margen:** 6.205 €. Es el mismo porcentaje en todas las líneas incluidas en la tarifa.
- **Residuo de redondeo:** aquí la suma da 20.400,00 exactos. Si sobrara o faltara un céntimo, se aplicaría a la línea de menor cantidad.
- **Agrupaciones:** las líneas se agrupan por módulo, y el coffee break va en una agrupación propia porque lleva otro IVA (regla: un solo IVA por agrupación).
- **Lo que no se envía:** la columna "Coste" es solo para ti (`lineas.coste_unitario` y `coste_total`). Nunca sale hacia el ERP.

## Paso 7 · `envios`: se manda al ERP

Tu módulo convierte las líneas en un `Documento` y llama a `registrarPresupuesto()` del ERP, a través de la interfaz `ServicioGeneral`. El ERP devuelve, por ejemplo, `PRE-2026-0460`. Entonces:
- **`cotizaciones`:** `presupuesto_ref` = PRE-2026-0460 y estado `enviada`;
- **`envios`:** se añade una fila con el JSON de lo mandado, como registro para auditar.

## Paso 8 · `ediciones`: el cliente acepta

El ERP lanza el evento `PresupuestoAceptado`. La cotización pasa a `aceptada` y se crea **una edición por grupo**:

| Código | Tipo | Cotización | Grupo | Plazas | Horas al día | Días | Fechas |
|---|---|---|---|---|---|---|---|
| CUR-BACK-2027-01 | cerrada | COT-2026-0003 | 1 | 15 | 8 | 15 | Las que acordéis |
| CUR-BACK-2027-02 | cerrada | COT-2026-0003 | 2 | 15 | 8 | 15 | Las que acordéis |

Cerrada = in company (una sola empresa). Cuando una edición cerrada empieza, termina o se cancela, tu módulo avisa al ERP para que facture por hitos.

## Paso 9 · `edicion_modulos`, `docentes` y `aulas`: la persona y el aula concretas

Cada edición tiene sus 3 módulos, así que son 6 filas. Aquí se asignan **personas y aulas reales**:

| Edición | Módulo | Horas | Docente | Coste real por hora | Aula |
|---|---|---|---|---|---|
| …-01 | Java | 60 | Docente autónomo | 50 € (el perfil decía 45) | Aula informática 1 |
| …-01 | SQL | 40 | … | … | Aula informática 1 |
| …-01 | PRL | 20 | Docente de plantilla | 32 € | Aula estándar |
| …-02 | Java · SQL · PRL | | | | Aula informática 2 / aula estándar |

- **`docentes`:** pueden ser de plantilla o autónomos.
- **`docente_recurso`:** qué perfiles puede cubrir cada docente (por ejemplo, el autónomo cubre DOC-JAVA).
- **`aulas`:** tienen capacidad (15) y un `recurso_id` que indica de qué tipo de espacio son (ESP-INF).
- **Comparar previsión y realidad:** al cotizar se usó el coste del perfil. El coste real queda en `edicion_modulos.coste_hora`.

## Paso 10 · `alumnos` y `matriculas`

| Tabla | Filas |
|---|---|
| `alumnos` | Los 30 empleados del cliente, con nombre, apellidos y NIF |
| `matriculas` | 15 en la edición …-01 y 15 en la …-02. `inscripcion_id` queda vacío, porque las plazas las paga la cotización |

**`inscripciones` no se usa aquí.** Es solo para convocatorias **abiertas**, donde cada empresa o particular compra sus plazas directamente, sin presupuesto. Esa plaza se confirma al cobrarla.

## Paso 11 · Las vistas: comprobar el resultado

| Vista | Qué te dice en este ejemplo |
|---|---|
| `v_cotizacion_margen` | Tarifa esperada 20.400 = repartida 20.400 · aparte 1.800 · coste 15.995 · margen 6.205 |
| `v_lineas_contrato` | Las 11 líneas tal como salen hacia el ERP, sin costes |
| `v_edicion_ocupacion` | Cada edición tiene 15 plazas de 15; mínimo alcanzado |

---

## Dos cosas que este ejemplo pone sobre la mesa (pendientes de decidir)

1. **No hay tabla de centros.** Ahora mismo, "el centro" es solo un texto (`aulas.ubicacion`), y su coste es el recurso de conserjería. Con un único centro basta. Si vais a tener varias sedes, conviene una tabla `centros` y un `aulas.centro_id`.
2. **La conserjería se cuenta por grupo: 15 días × 2 = 30.** Es correcto si los grupos van en fechas distintas. Pero si los dos grupos coinciden en fechas y en el mismo centro, el centro se abre una sola vez, y estarías cobrando y presupuestando el doble.

   **Pregunta:** ¿los grupos irán en paralelo o uno detrás de otro? Si pueden ir en paralelo, hace falta una forma de contar "por día de centro" y no "por día de grupo".
