# Formación y ERP: solución propuesta (2026-12-03)

**Para:** Javier, Jorge, Rodrigo (y Alberto, para que esté informado).

Este documento recoge cómo encajan formación y el ERP, por qué se ha decidido así y quién hace qué. Cada uno tiene además un documento propio con sus acciones técnicas:
- `2026-12-03_para_javier.md`
- `2026-12-03_para_jorge.md`
- `2026-12-03_para_rodrigo.md`

**Sustituye al documento de la fase 2 del 2026-12-02,** que no llegó a enviarse.

**Criterios con los que se ha decidido, por orden:**
1. Lo que pide el cliente.
2. Poca fricción entre el ERP y formación. Se reutiliza lo que el ERP ya tiene, aunque esto no excluye cambios en el ERP cuando el negocio los necesita.
3. Jorge es el dueño del módulo de formación.

---

## 0. Qué ha cambiado desde el 2 de diciembre

- **El cliente quiere que cada servicio lleve su propio IVA,** también en el ERP. En un mismo presupuesto, la docencia, el aula, los manuales y el coffee break pueden ir a tipos distintos.
- **El modelo de Jorge ya está en `main`** (PR #155, fusionada el 3-dic). Los modelos todavía convierten el dinero a `float`; se corrige en una PR pequeña.
- **Javier ha publicado un diseño de "IVA por partida"** (`docs/DISENO_IVA_POR_PARTIDA.md`, PR #173). El IVA va en cada **línea económica**, que es la partida o, si el concepto no tiene partidas, el propio concepto. Distingue sujeto, exento y no sujeto, con su motivo, y calcula igual que la factura. **Encaja con lo que necesita formación** y se toma como base.

---

## 1. Resumen de la solución

| # | Decisión | En una frase |
|---|---|---|
| E1 | **Un presupuesto de formación se hace entero en formación** | El comercial monta la oferta de un curso en la pantalla de Jorge. Los demás presupuestos, en la de Javier. No hay presupuestos que mezclen cursos con otros servicios de consultoría |
| E2 | **Formación crea la propuesta del ERP con el servicio que ya existe**, con **un concepto por servicio** | `GuardarPropuestaService::crear()` y `actualizar()`. Docencia, Aula, Manuales y Coffee break son cuatro conceptos sin partidas |
| E3 | **IVA en cada línea económica**, según el diseño de Javier (#173) | Cada concepto de formación lleva su tratamiento fiscal (tipo, exención y motivo), su unidad y su origen |
| E4 | **Los recursos se gestionan en el ERP** | El coordinador reserva aulas, saca manuales u ordenadores del almacén, compra el catering y contrata docentes externos con las herramientas que ya tiene el ERP |
| E5 | **Cambios de cantidad: liquidación por consumo** | Las líneas marcadas "se factura según consumo real" (por alumno, por ejemplo) se facturan con la cantidad real y el precio aceptado. El presupuesto aceptado no se toca |
| E6 | **Cambios de alcance: oferta complementaria, que genera un encargo nuevo** | Un servicio nuevo o un precio nuevo se presupuesta aparte. El cliente lo acepta y genera su propio encargo y su propia factura |
| E7 | **Pantalla de oferta propia en formación,** con los componentes comunes del ERP | Jorge usa `x-erp.formulario`, `x-erp.tabla`, etc. La pantalla de Javier sirve de referencia, no se copia |
| E8 | **Plantilla de servicios por curso** | Cada curso del catálogo dice qué servicios lleva. Al elegir el curso, la oferta genera sola sus líneas con la cantidad calculada, y el comercial pone los precios |

**Se mantienen de la fase 2:**
- **Versiones:** mientras la propuesta esté en borrador, se actualiza. Si ya se presentó, se crea una nueva y se cancela la anterior. Si ya se aceptó, no hay versión 2: cambios según E5 o E6.
- **La marca `es_formacion`:** solo la pone formación. Se retira del formulario del ERP la parte visual de formación, y las propuestas de formación no se editan desde el ERP.
- **Presentar, aceptar y rechazar** siguen el circuito normal del ERP.

---

## 2. Las decisiones, con sus razones

### E1. Un presupuesto de formación se hace entero en formación

**Por qué.** Los cursos no se venden junto con otros servicios de consultoría en el mismo presupuesto, y los presupuestos los hace el comercial. Un curso con docencia, aula, manuales y coffee break **no es mixto**: son cuatro líneas de una misma oferta de formación. El comercial entra por la pantalla de formación cuando vende un curso, y por la del ERP en los demás casos.

| A favor | En contra |
|---|---|
| Cada módulo sigue siendo de su dueño, y no hace falta coordinar dos editores sobre el mismo documento | El comercial usa dos pantallas según lo que venda |
| Formación tiene la información que el ERP no tiene: catálogo, ediciones, plazas, unidades | Si algún día se venden paquetes mixtos, habrá que revisarlo (se estudiaron tres alternativas: anotadas en el registro de decisiones) |

### E2. Formación crea la propuesta con el servicio del ERP, con un concepto por servicio

**Por qué un concepto por servicio y no un concepto por curso con partidas:**
- Al aceptarse, el ERP crea un proyecto con **un trabajo por concepto**. Así el coordinador recibe directamente su lista de tareas: Docencia, Aula, Manuales, Coffee break.
- La factura sale con **una línea por concepto**. Cada servicio aparece en la factura con su IVA, que es lo que pide el cliente.
- En el diseño de Javier, **un concepto sin partidas es una línea económica**, con su IVA, su unidad y su cantidad.

| A favor | En contra |
|---|---|
| Encajan a la vez el IVA por servicio, los trabajos del coordinador y las líneas de la factura | Se pierde la agrupación "un curso, un concepto". Si la oferta tiene dos ediciones, el nombre del concepto debe decir de cuál es ("PRL básico, 1-3 dic · Docencia") |
| Javier no tiene que programar nada para recibir los conceptos: su servicio ya los admite | Formación depende del formato del array del servicio de Javier. Se compensa con un test en formación |

### E3. IVA en cada línea económica (diseño #173 de Javier)

**Por qué.** Es lo que pide el cliente. El diseño de Javier ya resuelve lo difícil:
- distingue sujeto, exento y no sujeto, con su motivo;
- no se inventa el tratamiento a partir del servicio;
- respeta los presupuestos antiguos;
- calcula la cuota igual que la factura (sumando la base de cada tipo y redondeando una vez), así que el presupuesto y la factura cuadran al céntimo.

**Formación le pide añadir dos campos a cada concepto sin partidas:**
- **`ref_origen`:** la línea de la oferta de la que sale ese concepto (`linea_oferta:55`). Al guardar, el ERP crea conceptos nuevos con ids nuevos. Sin este campo, formación no sabría después qué concepto o qué línea de factura corresponde a cada línea suya, y lo necesita para la liquidación (E5).
- **`por_consumo`:** la marca "se factura según consumo real". Tiene que quedar en la versión que acepta el cliente y verse en el PDF, porque es parte de lo pactado.

**Puerta de seguridad (del propio diseño de Javier):** las propuestas con varios tipos de IVA no se pueden enviar ni aceptar hasta que facturación sepa facturarlas. Por eso la adaptación del borrador de factura (Rodrigo) está en el camino crítico.

### E4. Los recursos se gestionan en el ERP

**Presupuestar y ejecutar son cosas distintas.** El comercial presupuesta en formación. El coordinador ejecuta en el ERP, con lo que ya existe para cada trabajo o proyecto:

| Servicio | Herramienta del ERP |
|---|---|
| Docencia | Responsable interno del trabajo, o **contratación externa** con coste previsto y coste real |
| Aula | **Solicitud de espacio** por franjas, propia o externa con coste |
| Manuales, ordenadores | **Reserva de almacén** y entrega, o **solicitud de compra** → pedido → recepción |
| Coffee break | **Solicitud de compra** o contratación externa al proveedor |
| Otros costes | **Gastos** del proyecto |

| A favor | En contra |
|---|---|
| Las aulas, el almacén y los proveedores son de toda la consultora: así no se reserva dos veces la misma aula ni se reparte un stock que no existe | El coordinador trabaja en dos sitios: alumnos y matrículas en formación, recursos en el ERP. Formación enlaza a la ficha del proyecto para que el salto sea directo |
| No se duplica lo que ya funciona | Las tablas `material` y `contrato_docencia` de Jorge sobran. Están vacías y se retiran con una migración |

**Formación se queda con lo que es solo suyo:** catálogo, ediciones, alumnos, matrículas y, más adelante, asistencias y diplomas.

### E5. Cambios de cantidad: liquidación por consumo

**El presupuesto aceptado nunca se modifica.** Un cambio durante la ejecución se trata según su tipo:

| Tipo de cambio | Ejemplo | ¿Vuelve a la oferta? | Qué se hace |
|---|---|---|---|
| **A. Operativo, sin cambio de precio** | Otra aula, otra fecha, otro docente, otro proveedor | No | Se resuelve en la ejecución (ERP y edición de formación). Solo cambia el coste interno |
| **B. Cantidad, con precio unitario pactado** | 18 alumnos en vez de 15: 18 manuales y 54 coffee breaks | No | **Liquidación:** cantidad real × precio aceptado, solo en las líneas marcadas `por_consumo` |
| **C. Alcance o precio nuevo** | Un día más, un servicio nuevo | Sí, a formación | Oferta complementaria (E6) |

**Cómo funciona la liquidación:**
1. Al hacer la oferta, el comercial marca las líneas que se cobran según lo real. El texto del presupuesto lo deja claro, por ejemplo: "importe estimado para 15 alumnos; se facturará según alumnos reales a 8,00 €/alumno".
2. Al acabar la edición, el coordinador confirma en formación las cantidades reales. Formación las propone a partir de las matrículas.
3. Formación las registra en facturación (un servicio de Rodrigo).
4. El borrador de factura usa esas cantidades con los precios y el IVA aceptados.

| A favor | En contra |
|---|---|
| Es lo habitual en formación: se paga por alumno real | Trabajo en formación (marca y pantalla de liquidación) y en facturación (registro de cantidades y regla de cuadre) |
| El cliente lo acepta por adelantado, así que no hace falta otra aceptación | Hay que decidir qué es un "alumno real": ¿matriculado o asistente? (pregunta abierta) |

### E6. Cambios de alcance: oferta complementaria y encargo nuevo

Formación crea una oferta nueva enlazada a la original, que sigue el circuito normal: propuesta → aceptación → **encargo nuevo**, con su proyecto y su factura. **No requiere ningún cambio en el ERP.**

| A favor | En contra |
|---|---|
| Funciona hoy | Un mismo curso puede quedar en dos proyectos y dos facturas |
| Cada aceptación queda separada y es fácil de auditar | Si pasa a menudo, se estudiará colgar la ampliación del encargo original. Esa opción afecta a Javier (encargos), Alberto (trabajos) y Rodrigo (factura) |

### E7. Pantalla de oferta propia en formación

La pantalla de propuestas de Javier (920 líneas de Blade y 241 de JavaScript) está pensada para conceptos, partidas, varios destinatarios y logística. La oferta de formación necesita otras cosas: edición, servicio del catálogo, unidad, IVA por línea y la marca de consumo. Jorge la construye con los componentes comunes del ERP (`x-erp.formulario`, `tabla`, `modal`, `selector-relacion`, `estado`, `aviso`) y copia lo que le sirva de la de Javier, como el paso de revisión.

| A favor | En contra |
|---|---|
| Mismo aspecto que el resto del ERP, y solo con lo que la oferta necesita | Más trabajo al principio que copiar la pantalla de Javier |
| La pantalla de Javier no se toca y no se crea una copia que acabe desviándose | |

### E8. Plantilla de servicios por curso

**Por qué.** El catálogo de Jorge tiene cursos y servicios, pero nada dice qué servicios lleva cada curso. Sin eso, el comercial tendría que añadir a mano cada línea de cada oferta y acordarse de no dejarse ninguna. Además, cada curso necesita cosas distintas:
- Python necesita aula informática y ordenadores;
- PRL, un aula normal;
- Impresión 3D, impresoras y filamento.

**Cómo.** Una tabla nueva de formación, `curso_servicio`: la **plantilla** de cada curso, que se rellena una vez en el catálogo. Al elegir el curso en una oferta, cada fila se copia a una línea, con la cantidad calculada según la unidad del servicio:

| Unidad | Cantidad |
|---|---|
| hora | horas |
| día | días |
| alumno | alumnos |
| alumno y día | alumnos × días |
| ud | la cantidad que indique la plantilla, por ejemplo 5 impresoras |

La plantilla dice además si la línea es **obligatoria** (el comercial no la puede quitar) y si es **por consumo** (E5). En la línea, el comercial puede cambiarlo todo menos quitar una obligatoria.

**Ejemplo:** Python, 15 alumnos, 15 días de 4 h.

| Línea | Unidad | Cantidad |
|---|---|---|
| Docencia | hora | 60 |
| Aula informática | hora | 60 |
| Equipo informático | alumno | 15 |
| Manual | alumno | 15, por consumo |
| Coffee break | alumno y día | 225, por consumo |

El comercial solo ha escrito alumnos, días, horas y precios.

**Lo que no decide el comercial:** si el aula es propia o alquilada, o de dónde salen los ordenadores. Eso lo decide el coordinador en el ERP (E4). La oferta vende *qué* necesita el curso; el ERP resuelve *cómo* se consigue.

| A favor | En contra |
|---|---|
| El comercial no se olvida de ninguna línea, y las cantidades salen solas | Hay que mantener la plantilla de cada curso. Hasta que haya una pantalla de catálogo, con SQL |
| Un curso con otras necesidades se configura con datos, sin programar | El catálogo de servicios tiene que distinguir bien cada uno: "Aula informática" y "Aula estándar" son servicios distintos |

**Más adelante:** cada servicio tendrá un **precio de referencia** (`precio_referencia`, precio de venta, nunca coste) y un **IVA por defecto** (`iva_defecto`). Se copiarán a la línea al generarla, y el comercial los podrá cambiar.

---

## 3. El flujo completo

| # | Paso | Quién | Dónde | Resultado |
|---|---|---|---|---|
| 1 | Preparar la oferta: curso del catálogo y edición (fechas, lugar, plazas). Las líneas salen de la plantilla del curso (E8), una por servicio, con unidad, cantidad calculada y "por consumo". El comercial pone precios y tratamiento fiscal, y ajusta lo que haga falta | Comercial | Formación | Oferta BORRADOR |
| 2 | Enviar: formación crea la propuesta con un concepto por línea | Comercial | Formación → ERP | Oferta ENVIADO, propuesta en borrador |
| 3 | Presentar al cliente y registrar su decisión | Comercial | ERP comercial | Encargo aceptado o rechazado. Formación lo lee y actualiza la oferta |
| 4 | Arranque: el ERP crea el proyecto con un trabajo por servicio | Automático | ERP proyectos | Proyecto pendiente |
| 5 | Preparar recursos (tabla de E4) | Coordinador | ERP | Trabajos en curso |
| 6 | Matricular a los alumnos | Coordinador | Formación | Edición con alumnos |
| 7 | Ejecutar y cerrar los trabajos | Coordinador | ERP | Encargo finalizado (automático) |
| 8 | Liquidar las líneas "por consumo" | Coordinador | Formación → facturación | Cantidades reales registradas |
| 9 | Facturar: una línea por servicio, con su IVA y el desglose | Administración | ERP facturación | Factura emitida y cobros |

### Ejemplo: curso de PRL para 15 alumnos, 3 días

Los tipos de IVA son **solo un ejemplo**. Los reales los fija la asesoría: la formación puede estar exenta según quién la imparta, y lo accesorio puede seguir a lo principal.

| Concepto (línea de la oferta) | Unidad | Cantidad | Precio | IVA (ejemplo) | Base | Cuota | ¿Por consumo? |
|---|---|---|---|---|---|---|---|
| Docencia | hora | 20 | 50,00 | exento | 1.000,00 | 0,00 | No |
| Aula | hora | 20 | 9,00 | 21 % | 180,00 | 37,80 | No |
| Manuales | alumno | 15 | 8,00 | 4 % | 120,00 | 4,80 | **Sí** |
| Coffee break | alumno_dia | 45 | 4,00 | 10 % | 180,00 | 18,00 | **Sí** |
| **Presupuesto aceptado** | | | | | **1.480,00** | **60,60** | Total **1.540,60** |

Asisten **18 alumnos**. Con la liquidación: manuales 18 × 8,00 = 144,00 (cuota 5,76); coffee break 54 × 4,00 = 216,00 (cuota 21,60). La factura queda en base **1.540,00**, cuota **65,16** y total **1.605,16**. El presupuesto aceptado sigue diciendo 1.540,60.

---

## 4. Quién hace qué (resumen; el detalle, en cada documento)

| Persona | Qué | Necesita antes |
|---|---|---|
| **Jorge** | Corregir los casts `float`. Catálogos en una migración (fase 1). Retirar `material` y `contrato_docencia`. `linea_oferta.por_consumo` y `oferta.oferta_origen_id`. Plantilla de servicios por curso (`curso_servicio`). Pantalla de oferta. Adaptador de envío. Estados de vuelta. Pantalla de liquidación. Enlaces al ERP | El acuerdo del contrato fiscal (para su catálogo de IVA), y los campos de Javier para enviar |
| **Javier** | Retirar la parte visual de formación y bloquear la edición de sus propuestas (P1-P4). Operación de cancelar propuesta (P5). Implementar su diseño #173 con `unidad`, `ref_origen` y `por_consumo` en las líneas económicas (P6) | El acuerdo del contrato fiscal |
| **Rodrigo** | Borrador de factura para propuestas con IVA por línea (la puerta del diseño #173). Unidad y motivo de exención en las líneas de factura. Registro de cantidades liquidadas y regla de cuadre con liquidación | El formato de la versión v2 de Javier |
| **Alberto** | Nada obligatorio. Los proyectos de formación llegarán con un trabajo por servicio | — |

## 5. Orden de trabajo

| Etapa | Qué | En paralelo |
|---|---|---|
| **1. Ya** | Jorge: casts, fase 1 y plantilla por curso. Javier: P1-P4. **Reunión de los tres** para cerrar el contrato fiscal: tratamientos, motivos, formato v2, `unidad`, `ref_origen`, `por_consumo` | Sí |
| **2** | Javier: diseño #173 (migración, servicio, formulario, PDF) y P5. Rodrigo: adaptar el borrador de factura a la versión v2. Jorge: pantalla de oferta y adaptación de su catálogo de IVA | Sí, contra el formato acordado |
| **3** | Pruebas conjuntas propuesta → aceptación → borrador con el ejemplo de PRL. Solo entonces se habilitan las propuestas con varios tipos de IVA. Jorge: adaptador de envío y estados de vuelta | — |
| **4** | Rodrigo: registro de liquidaciones. Jorge: pantalla de liquidación | Sí |
| **Más adelante** | Precio de referencia e IVA por defecto en `servicio` (`precio_referencia`, `iva_defecto`). Anticipos (tarea 5 de facturación; el dato ya existe en `oferta.anticipo_pago`), rectificativas, ampliación sobre el mismo encargo, alumnos y RGPD, asistencias, convocatorias abiertas | — |

## 6. Preguntas abiertas

1. **¿Cuándo nace la edición del curso?** ¿Antes de la oferta (calendario propio), con la oferta, o al aceptarse?
2. **¿Entran ya las convocatorias abiertas** (alumnos que se apuntan y pagan por su cuenta)? Afectaría a quién se factura.
3. **¿Qué es un alumno real** para la liquidación: matriculado o asistente?
4. **Tratamiento fiscal de cada servicio** (exención de la formación, accesorios): lo valida la asesoría.
5. **Anticipo con liquidación:** ¿el anticipo se calcula sobre el importe estimado y la factura final descuenta lo anticipado?
