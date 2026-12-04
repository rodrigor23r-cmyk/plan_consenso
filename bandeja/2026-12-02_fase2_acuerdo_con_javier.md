# Fase 2: acuerdo entre formación y el ERP (2026-12-02)

> **SUSTITUIDO el 2026-12-03** por `2026-12-03_formacion_erp_solucion.md` y los documentos personales (`_para_javier`, `_para_jorge`, `_para_rodrigo`). El mensaje a Javier de este documento **no se envió**. El cambio principal es que el cliente quiere el IVA por servicio, así que D2 queda anulada. D1, D3, D4 y D5 siguen valiendo, con un concepto por servicio en vez de uno por edición.

Este documento recoge las decisiones de la fase 2, por qué se han tomado, qué se gana y qué se pierde con cada una, el mensaje para Javier y cómo cambian las fases siguientes.

**Criterios con los que se ha decidido, por orden:**
1. **Mínima fricción entre el ERP y formación.** Se reutiliza lo que el ERP ya tiene, y a Javier se le pide lo menos posible.
2. **Jorge es el dueño del módulo de formación.** Lo que es de formación se hace en formación. Lo que el ERP haya hecho de formación por su cuenta se corrige.

## Resumen

| # | Decisión | Quién trabaja |
|---|---|---|
| D1 | Formación crea la propuesta llamando al servicio que **ya existe** en el ERP: `GuardarPropuestaService::crear()` | Jorge |
| D2 | **Un solo tipo de IVA por oferta** (0, 4, 10 o 21 %). Fuera el 5 % | Jorge |
| D3 | **Versión 2:** si la propuesta del ERP sigue en borrador, se actualiza la misma; si ya se presentó, se crea una nueva y se cancela la anterior | Jorge + Javier (cancelar) |
| D4 | La casilla "Esta propuesta es formación" del ERP: **se quita la parte visual y se queda la columna `es_formacion`**, que solo pone formación. Se quita la plantilla "Formación corporativa" y **el ERP no deja editar** a mano una propuesta de formación | Javier |
| D5 | (Consecuencia) **Presentar la propuesta al cliente, aceptarla o rechazarla se sigue haciendo en el ERP**, como cualquier otra propuesta | Nadie: ya funciona |

---

## Fase 2.1: las decisiones, una a una

### D1. Formación llama a `GuardarPropuestaService::crear()`

**Qué es.** El ERP ya tiene un servicio público que crea propuestas:
- `crear(array $datos): int` → crea la propuesta en estado `borrador` y devuelve su id;
- `actualizar(int $id, array $datos): int` → guarda una revisión nueva mientras siga en borrador;
- `datos(int $id): array` → lee la propuesta.

Recibe **conceptos con partidas** (cada partida con nombre, unidad, cantidad y precio unitario). Calcula los importes con enteros, sin float, y guarda el historial de versiones.

Jorge escribe en formación un **adaptador**: lee la oferta y sus líneas, monta ese array y llama a `crear()`. El id que devuelve se guarda en `oferta.propuestas_id`.

**Por qué.** Javier no tiene que programar nada para que funcione, y el módulo de formación decide qué manda.

| A favor | En contra |
|---|---|
| Cero trabajo para Javier en la parte central | Formación depende del **formato interno** del array del ERP. Si Javier cambia las claves (`conceptos`, `partidas`...), el adaptador se rompe. Se compensa con un test en formación que lo detecte |
| Las validaciones de importes y el historial de versiones del ERP se aplican también a formación, sin duplicarlos | El servicio espera un **usuario con sesión iniciada** (lo usa como autor de la versión y para el alcance comercial). Por eso el envío tiene que hacerse desde una pantalla, no desde un proceso en segundo plano |
| Todo ocurre en el mismo proyecto y en la misma transacción de base de datos | El contrato v0.5 (el `Documento`, los eventos, el simulador) deja de usarse. Queda como referencia |

### D2. Un solo tipo de IVA por oferta

**Qué es.** La propuesta del ERP tiene **un tipo de IVA para todo el presupuesto**, y solo admite 0, 4, 10 o 21. Antes de enviar, formación comprueba que todas las líneas vigentes de la oferta tienen el mismo tipo. Si no, no deja enviar y explica por qué. El 5 % (`especial`) desaparece del catálogo; ya está quitado en el documento de la fase 1.

**Por qué.** No obliga a cambiar nada en el ERP, y cubre el caso normal. En el IVA, lo accesorio sigue a lo principal: el aula, el manual o el coffee break de un curso suelen tributar como el propio curso, así que un presupuesto de formación lleva normalmente un solo tipo. Es una orientación general; lo debe confirmar la gestoría.
- **Centro autorizado:** todo exento (0 %), con la causa de exención en la factura.
- **Si no lo es:** todo al 21 %.

| A favor | En contra |
|---|---|
| El ERP no cambia | **No se puede hacer un presupuesto con líneas de IVA distinto.** Si hace falta (libros vendidos aparte al 4 %, un catering contratado como servicio independiente al 10 %...), son **dos ofertas**: dos presupuestos, dos encargos y dos facturas |
| Cubre el caso normal de formación | `linea_oferta.tipo_iva_id` se queda en cada línea pero tiene que coincidir en todas. Lo controla una validación, no la base de datos |
| **Se puede deshacer:** el modelo de Jorge ya guarda el IVA por línea, y la factura del ERP ya admite un IVA por línea con su desglose. Solo cambiarían la propuesta (Javier) y la copia del IVA al crear el borrador de factura (facturación) | Se pierde el 5 %, que no se aplica a la formación |

### D3. Versión 2 de una oferta

**Qué es.**
- **La propuesta del ERP sigue en `borrador`** (sin envíos ni encargos): formación llama a `actualizar()` sobre **la misma** propuesta. El ERP guarda una revisión nueva. La oferta v1 pasa a SUSTITUIDO y la v2 apunta a la misma propuesta.
- **La propuesta ya se presentó al cliente:** formación crea una propuesta **nueva** con `crear()`, pide al ERP que **cancele** la anterior, y la oferta v1 pasa a SUSTITUIDO.
- **El cliente ya la aceptó** (hay un encargo aceptado): no se permite la versión 2. Es un pedido en firme: se cambia por otros medios, no con una oferta nueva.

**Por qué.** Es lo que el ERP ya hace con sus propias propuestas: solo deja editar los borradores, y lo comprometido no se toca. Además, el cliente nunca tiene dos presupuestos vivos de lo mismo.

| A favor | En contra |
|---|---|
| Respeta la política del ERP: lo que ya se ha enviado no se modifica | **El ERP no tiene hoy ninguna operación para cancelar una propuesta**: el estado `cancelada` existe, pero nada lo pone. Hay que pedírsela a Javier (petición P5) |
| En el ERP no quedan dos propuestas activas de la misma venta | Una venta con varias versiones presentadas deja varias propuestas en el ERP (las anteriores, canceladas). Es el precio de no tocar lo que ya se envió |
| Mientras sea borrador, la propuesta conserva su número y su historial | Hay que leer el estado de la propuesta antes de decidir qué camino seguir: un poco más de lógica en el adaptador |

### D4. La casilla "Esta propuesta es formación" del ERP

**Qué es hoy** (issue #133, commit del 2026-11-30):
1. una columna `propuestas.es_formacion`;
2. en el formulario de propuestas, una casilla y una sección con 3 cursos escritos en la vista, más nombre, descripción, modalidad y horas, que solo se guardan en el JSON de la versión;
3. en el catálogo comercial de JavaScript, una plantilla "Formación corporativa" con precios inventados.

Javier lo hizo para tener algo visual con lo que trabajar mientras Jorge terminaba el modelo. Ya ha cumplido su función.

**Qué se decide:**
- se quita la casilla y la sección del formulario, y sus reglas del `PropuestaRequest`;
- se quita la plantilla "Formación corporativa" del JavaScript;
- **la columna se queda**, y solo la pone a `true` el módulo de formación al llamar a `crear()`;
- se corrige el servicio para que, al editar, la marca **no vuelva a `false`**;
- el ERP **no deja editar desde su formulario** una propuesta con `es_formacion = 1`.

**Por qué.**
- **Una sola puerta.** La formación entra siempre por la oferta de Jorge, con su catálogo, su edición y sus plazas.
- **La columna es útil.** Es la única forma de que el ERP sepa, sin leer tablas de formación, qué propuestas vienen de formación. La marca anterior (`origen`) se retiró el 23-11.
- **Por qué bloquear la edición.** Si un comercial cambiara precios en el ERP, la oferta de Jorge dejaría de coincidir con la propuesta.

| A favor | En contra |
|---|---|
| Para Javier es sobre todo **borrar código**; sin migraciones | Las propuestas de prueba creadas con la casilla se quedan con `es_formacion = 1` sin oferta detrás. Confirmado el 2026-12-02: son solo datos de prueba, así que da igual |
| Jorge controla todo lo que es formación | Javier tiene que aceptar que esa columna "pertenece" a formación |
| El ERP puede mostrar "Formación" en sus listados sin depender de las tablas de Jorge | Un comercial que quiera corregir algo de una propuesta de formación tiene que hacerlo en formación, que generará una versión nueva (D3). Es intencionado |

**Opciones descartadas:**
- **Quitarlo todo, columna incluida:** hace falta una migración, y el ERP dejaría de saber qué propuestas son de formación.
- **Que el formulario cargue el catálogo de Jorge:** el ERP dependería de tablas de formación y seguirían existiendo dos puertas.

### D5. Presentar, aceptar y rechazar se quedan en el ERP

El bloqueo de D4 afecta solo a **editar** el contenido (conceptos, precios, título). Presentar la propuesta a la empresa, registrar la aceptación o el rechazo, el encargo y la factura siguen el circuito normal del ERP. Formación **no** duplica ese circuito. Más adelante (fase 5), formación leerá ese estado para pasar la oferta a ACEPTADO o RECHAZADO.

---

## Fase 2.2: mensaje para Javier

> Hola, Javier:
>
> Jorge ya tiene el modelo de formación en la PR #155 (migraciones y modelos), y hemos cerrado cómo se conecta con el ERP. La buena noticia es que **casi todo funciona con lo que ya tienes**: formación llamará directamente a `GuardarPropuestaService::crear()`, pasando las líneas de la oferta como conceptos y partidas, con `es_formacion => true`, y guardará el id de la propuesta. Presentarla, aceptarla, el encargo y la factura siguen tu circuito de siempre.
>
> Gracias por la UI de formación en propuestas: nos ha servido de referencia mientras Jorge terminaba el modelo. Ahora que existe el módulo, para que haya una sola puerta de entrada, te pedimos estos cambios. Son casi todos borrar código:
>
> **P1. Quitar la UI de formación del formulario de propuestas.**
> - `resources/views/comercial/propuestas/create.blade.php`: la casilla `es-formacion` y la sección `datos-formacion` (líneas 86-148) y el JavaScript que las controla (línea 871 en adelante).
> - `app/Http/Requests/Comercial/PropuestaRequest.php`: las reglas `es_formacion` y `formacion.*` (líneas 55-61). Así el formulario del ERP nunca puede marcar una propuesta como formación.
> - `GuardarPropuestaService`: `$snapshot['formacion']` (línea 245) ya no hace falta.
>
> **P2. Que la marca no se pierda al editar.** En `GuardarPropuestaService`, línea 163, hoy es `(bool) ($datos['es_formacion'] ?? false)`. Al editar, la pondría a `false`. Proponemos:
> `(bool) ($datos['es_formacion'] ?? ($actual->es_formacion ?? false))`
> La columna se queda. Solo la pone a `true` formación al llamar a `crear()`.
>
> **P3. Quitar la plantilla "Formación corporativa"** de `public/js/comercial-propuestas.js` (línea 85). La opción "Formación" del tipo de partida puede quedarse; incluso la usaremos.
>
> **P4. Que no se pueda editar desde el ERP una propuesta con `es_formacion = 1`.** En `PropuestaController`: en `edit()` y `update()`, rechazar con un mensaje del tipo "Esta propuesta se gestiona desde Formación"; en `show()`, mostrarla como no editable.
> **Importante:** no lo metas en `PoliticaEdicionPropuesta::permiteEditar()`, porque `GuardarPropuestaService::actualizar()` también la usa, y formación necesita llamar a `actualizar()` mientras la propuesta sea borrador. Presentar, aceptar y rechazar sí deben seguir funcionando.
>
> **P5. Una operación para cancelar una propuesta.** El estado `cancelada` existe, pero no hay nada que lo ponga. La necesitamos para la versión 2 de una oferta que ya se presentó: formación crea una propuesta nueva y cancela la anterior. Algo como `CancelarPropuestaService::cancelar(int $propuestaId, string $motivo): void`, que:
> - ponga la propuesta en `cancelada` y cancele sus encargos pendientes;
> - **se niegue** si hay algún encargo aceptado o alguna factura;
> - deje constancia en el historial.
>
> Los detalles internos los decides tú. Si quieres que tenga botón en el ERP, mejor, pero a nosotros nos basta el servicio.
>
> Una pregunta: ¿las propuestas que se hayan creado con la casilla son solo de prueba? Si hay alguna real, la revisamos juntos.
>
> Lo ideal sería una PR tuya con P1-P5. Jorge puede revisarla. Y si algo de esto te choca con lo que tienes en marcha, dínoslo y lo ajustamos.
>
> Gracias.

---

## Fase 2.3: qué hace Jorge mientras tanto (no tiene que esperar a Javier)

1. **Fase 1** (catálogos en una migración), ya **sin el 5 %**.
2. **Constantes de estados** (`EstadoOferta::BORRADOR`...), como se propone al final del documento de la fase 1.
3. **Repasar el formato del array** del anexo de abajo y comprobar que sale de sus tablas sin cambiar el modelo.

## Fase 2.4: cuándo está cerrada la fase 2

- [ ] Javier ha respondido al mensaje, y P1-P5 están aceptadas o ajustadas.
- [ ] La PR de Javier está fusionada y sus tests pasan.
- [ ] Una propuesta creada desde el formulario del ERP tiene `es_formacion = 0`, y ya no aparece la sección de formación ni la plantilla.
- [ ] Una propuesta con `es_formacion = 1` no se puede editar desde el ERP, pero sí presentar, aceptar y rechazar.
- [ ] `GuardarPropuestaService::actualizar()` sigue funcionando para una propuesta de formación en borrador, y la marca sigue a 1.
- [ ] Existe la operación de cancelar, con un test que demuestra que se niega si hay un encargo aceptado.

## Fase 2.5: cómo cambian las fases siguientes

| Fase | Antes | Ahora |
|---|---|---|
| 3 | Contrato v0.6 con ids, eventos y simulador | **Una nota corta con el formato del array** (el anexo de abajo, revisado). El contrato v0.5 y el simulador quedan como referencia |
| 4 | Servicio "enviar oferta" contra la interfaz del contrato | **Adaptador** que monta el array, comprueba el IVA único, llama a `crear()`, guarda `propuestas_id` y pasa la oferta a ENVIADO. Test con el ejemplo PRL de 1.480,00 |
| 5 | Estados de vuelta mediante eventos | Formación **lee** el estado de la propuesta y de sus encargos (aceptado, rechazado o cancelado) para actualizar la oferta. Además, la versión 2 según D3, usando la cancelación de P5 |
| 6-8 | Sin cambios | Pantallas Blade; alumnos y RGPD; docentes, material e itinerarios |

---

## Anexo: borrador del formato que formación pasará a `crear()` (para la fase 3)

Para comprobarlo en la fase 3; puede cambiar al revisarlo con Jorge.

| Clave del array | De dónde sale en formación | Observaciones |
|---|---|---|
| `titulo` | `oferta.descripcion` | Máximo 255 |
| `descripcion` | Nombre y fechas de las ediciones | Opcional |
| `fecha_propuesta` | Hoy | |
| `tipo_iva` | `tipo_iva.porcentaje_iva` común a todas las líneas vigentes | Solo 0, 4, 10 o 21 (D2) |
| `es_formacion` | `true` | (D4) |
| `destinatarios` | `[['empresa_id' => oferta.cliente_id]]` | El ERP rellena el nombre de la empresa |
| `conceptos[]` | **Uno por edición** de las líneas vigentes | En la factura, cada concepto será **una línea** con la suma de sus partidas |
| `conceptos[].concepto` | `curso_edicion.nombre` | |
| `conceptos[].descripcion` | Fechas y lugar de la edición | |
| `conceptos[].partidas[]` | **Una por `linea_oferta` vigente** de esa edición | |
| `…partidas[].nombre` | `linea_oferta.detalle` | |
| `…partidas[].tipo` | `'formacion'` | Ya existe como tipo de partida en el ERP |
| `…partidas[].unidad` | `unidad_servicio.codigo` | Máximo 30 |
| `…partidas[].cantidad` | `linea_oferta.cantidad`, como texto `"20.00"` | Máximo 2 decimales, nunca float |
| `…partidas[].precio_unitario` | `linea_oferta.precio_unitario`, como texto `"50.00"` | Ídem |

Para el ejemplo PRL salen un concepto ("PRL básico") y 4 partidas, con un total de 1.480,00 € al 0 %.
