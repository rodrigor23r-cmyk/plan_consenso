# Formación ⇄ ERP: guía para integrar tu modelo

> **Para:** Jorge
> **Sobre:** cómo encaja tu modelo de datos de formación (`Jorge_modelo.sql`) en el ERP general de Javier (`campusedx/ERP_consultoria`)
> **Fecha:** 2026-11-21
>
> Hola, Jorge. Tú te has ocupado del modelo de datos, y yo de cómo habla formación con el ERP. Aquí te resumo todo lo que he tenido que entender por el camino, para que tengas el cuadro completo antes de meter tu modelo en el repositorio del ERP. Todo sale de nuestro repositorio `plan_consenso`; al final tienes [dónde está cada cosa](#10-dónde-está-cada-cosa).

## Índice

1. [Resumen en 10 líneas](#1-resumen-en-10-líneas)
2. [Los cambios en tu modelo (recordatorio)](#2-los-cambios-en-tu-modelo-recordatorio)
3. [Cómo se comunica formación con el ERP](#3-cómo-se-comunica-formación-con-el-erp)
   - 3.1 [La idea: órdenes y hechos](#31-la-idea-órdenes-y-hechos)
   - 3.2 [Reglas del contrato](#32-reglas-del-contrato)
   - 3.3 [La interfaz `ServicioGeneral` (órdenes)](#33-la-interfaz-serviciogeneral-órdenes)
   - 3.4 [Los eventos (hechos)](#34-los-eventos-hechos)
   - 3.5 [El recorrido completo de un presupuesto](#35-el-recorrido-completo-de-un-presupuesto)
   - 3.6 [Qué crea el ERP con lo que le mandamos](#36-qué-crea-el-erp-con-lo-que-le-mandamos)
4. [La estructura del documento y de sus líneas](#4-la-estructura-del-documento-y-de-sus-líneas)
   - 4.1 [`Documento`](#41-documento)
   - 4.2 [`Cliente`](#42-cliente)
   - 4.3 [`Linea`](#43-linea)
   - 4.4 [Unidades](#44-unidades)
   - 4.5 [Agrupación e IVA](#45-agrupación-e-iva)
   - 4.6 [Formatos del dinero](#46-formatos-del-dinero)
   - 4.7 [Ejemplo completo](#47-ejemplo-completo)
   - 4.8 [De tus tablas a cada campo](#48-de-tus-tablas-a-cada-campo)
5. [Herramientas para trabajar por separado: simulador y stub](#5-herramientas-para-trabajar-por-separado-simulador-y-stub)
6. [Cómo meter tu modelo en el ERP, paso a paso](#6-cómo-meter-tu-modelo-en-el-erp-paso-a-paso)
   - 6.1 [Normas del repositorio del ERP](#61-normas-del-repositorio-del-erp)
   - 6.2 [Paso 0: decisiones previas](#62-paso-0-decisiones-previas-antes-de-escribir-código)
   - 6.3 [Paso 1: la issue](#63-paso-1-la-issue)
   - 6.4 [Paso 2: la rama](#64-paso-2-la-rama)
   - 6.5 [Paso 3: las migraciones](#65-paso-3-las-migraciones)
   - 6.6 [Paso 4: las entidades (modelos Eloquent)](#66-paso-4-las-entidades-modelos-eloquent)
   - 6.7 [Paso 5: semillas y pruebas](#67-paso-5-semillas-y-pruebas)
   - 6.8 [Paso 6: push y Pull Request](#68-paso-6-push-y-pull-request)
   - 6.9 [Lo que viene después (no es tu PR)](#69-lo-que-viene-después-no-es-tu-pr)
7. [Choques con el ERP y claves foráneas](#7-choques-con-el-erp-y-claves-foráneas)
8. [Lo que no se hace nunca](#8-lo-que-no-se-hace-nunca)
9. [Preguntas abiertas](#9-preguntas-abiertas)
10. [Dónde está cada cosa](#10-dónde-está-cada-cosa)
11. [Glosario rápido](#11-glosario-rápido)

---

## 1. Resumen en 10 líneas

1. **Formación es nuestra; presupuestar, facturar y cobrar es del ERP de Javier.** Eso vale para todos los servicios de la consultora.
2. Formación **no** guarda facturas ni cobros: manda al ERP un **presupuesto con todas sus líneas y todas con precio**, y el ERP hace el resto.
3. Se comunican con un **contrato** en PHP (`app/Contratos/ServicioGeneral/`), que **Javier ya tiene integrado** en su repositorio.
4. Cuando formación **necesita una respuesta**, llama a un **método** de la interfaz `ServicioGeneral`. Por ejemplo, para registrar un presupuesto y recibir la referencia del ERP.
5. Cuando alguien **solo tiene que enterarse** de algo, se lanza un **evento de Laravel**. Por ejemplo, "el cliente aceptó" o "el curso ha terminado".
6. **Misma aplicación, misma base de datos, todo síncrono y dentro de una transacción:** si falla una parte, se deshace todo.
7. **Nunca salen costes ni márgenes** de formación, y **el dinero nunca viaja como `float`**.
8. Cada parte **solo escribe en sus tablas**. La única tabla del ERP que formación usa es `empresas`, los clientes, y solo la **lee**.
9. Para trabajar sin depender el uno del otro hay dos herramientas: un **simulador** (hace de formación ante el ERP) y un **stub** (hace de ERP ante formación).
10. Tu modelo entra en el ERP por el camino normal: **issue → rama → migraciones → modelos → Pull Request**. Antes hay que decidir con Javier qué formación se queda, porque él tiene una propia.

---

## 2. Los cambios en tu modelo (recordatorio)

Ya los conoces (están en `PETICION_CAMBIOS_JORGE.md`), así que solo los listo.

**Arreglos para que el modelo se pueda usar**

| # | Cambio | Tabla |
|---|---|---|
| A1 | Quitar `ascii` de `curso.nombre`; ampliar `nombre` a 150 y `descripcion` a 240 | `curso` |
| A2 | Marcar `AUTO_INCREMENT` en el `id` | `presupuesto`, `alumno`, `material`, `matriculacion` |

**Cambios para poder mandar presupuestos al ERP**

| # | Cambio | Tabla |
|---|---|---|
| B1 | Tabla nueva `tipo_iva` (`id`, `codigo`, `nombre`, `porcentaje` DECIMAL(5,2)) y `linea_presupuesto.tipo_iva_id` obligatoria con clave foránea | `tipo_iva`, `linea_presupuesto` |
| B2 | Unidad de medida, con lista cerrada de valores (ver [4.4](#44-unidades)) | `servicio` |
| B3 | `empresa_id` (entero sin signo): el id del cliente **en el ERP** | `cliente` |
| B4 | `ref_erp` VARCHAR(40), vacía hasta el envío, y `version` INT, que empieza en 1 | `presupuesto` |

**Filas iniciales (datos, no estructura)**
- `estado_presupuesto`: Borrador, Enviado, Aceptado, Rechazado, Anulado.
- `estado_curso`: Previsto, En curso, Finalizado, Cancelado.

**Para más adelante:** número de presupuesto único, fechas opcionales en `curso`, cantidades con decimales y precios con 4 decimales, porcentaje de IVA copiado en la línea, `modulo_id` en la línea, catálogo de cursos reutilizable, cursos abiertos con varias empresas o particulares, y ajustes de `usuario` para Laravel. Algunos de estos puntos se cruzan con la integración: te los señalo en la [sección 7](#7-choques-con-el-erp-y-claves-foráneas).

---

## 3. Cómo se comunica formación con el ERP

### 3.1 La idea: órdenes y hechos

Hay **dos mecanismos**, y cada uno se usa para una cosa:

| Situación | Mecanismo | Por qué |
|---|---|---|
| Formación necesita una **respuesta** (la referencia del presupuesto en el ERP) | **Método** de la interfaz `ServicioGeneral` | Un método devuelve un valor; un evento no |
| Alguien solo tiene que **enterarse** de algo | **Evento** de Laravel | Quien avisa no necesita saber quién escucha |

**La interfaz es como el enchufe de la pared.** Define la forma de la clavija, y formación solo necesita que la clavija encaje: le da igual cómo genera la electricidad el ERP. Javier ya tiene su "central": la clase `ServicioGeneralErp` (en `app/Services/Integraciones/`), registrada en su `AppServiceProvider`:

```php
$this->app->bind(\App\Contratos\ServicioGeneral\ServicioGeneral::class, ServicioGeneralErp::class);
```

Cuando el código de formación pide un `ServicioGeneral`, Laravel le entrega esa clase. En las pruebas se le puede entregar otra (el stub, [sección 5](#5-herramientas-para-trabajar-por-separado-simulador-y-stub)).

**Un evento es como el timbre de casa.** El cartero llama (el evento) y eres tú quien decide abrir (el *listener*). Un evento **no cambia datos por sí mismo**: es el *listener* de cada parte el que actualiza **sus propias tablas**.

```
              ÓRDENES (métodos: esperan respuesta)
  FORMACIÓN  ─────────────────────────────────────────►  ERP
             registrarPresupuesto(Documento) → "PRE-2026-0457"
             registrarPedido(Documento)      → PedidoRegistrado
             anular(ref, motivo)             → nada

              HECHOS (eventos: nadie espera respuesta)
  FORMACIÓN  ─────────────────────────────────────────►  ERP
             EdicionIniciada / EdicionFinalizada / EdicionCancelada

  FORMACIÓN  ◄─────────────────────────────────────────  ERP
             PresupuestoAceptado / PresupuestoRechazado / PedidoPagado
```

### 3.2 Reglas del contrato

Son las ocho reglas de la cabecera de `contrato_servicio_general.php`:

1. **Órdenes → interfaz `ServicioGeneral`.** La implementa el ERP y formación la llama.
2. **Hechos → eventos de Laravel**, en los dos sentidos.
3. **Todo es síncrono y va dentro de la transacción de quien llama** (o de quien lanza el evento). Si una de las dos partes falla, se deshace todo. Por eso **no hay** colas, reintentos, bandejas de salida ni claves de idempotencia. Condiciones para que funcione:
   - la misma conexión de base de datos;
   - *listeners* síncronos (o, si alguno va a cola, con `$afterCommit = true`).
4. **Dinero y cantidades siempre como texto con decimales fijos, nunca `float`.** Lo detallo en [4.6](#46-formatos-del-dinero).
5. **Nunca viajan costes ni márgenes.** Los costes de `material` y `contrato_docencia` son internos.
6. **Cada parte guarda las referencias de la otra** (tu `presupuesto.ref_erp`) y **nunca lee ni escribe las tablas de la otra.** Única excepción: `empresas`, el maestro de clientes del ERP. Formación la **lee** para elegir cliente y guarda `empresa_id` con clave foránea, pero **no escribe** en ella. A los particulares los da de alta el ERP.
7. **Una agrupación es un concepto de la propuesta del ERP** y sus líneas son las partidas. Todas las líneas de una agrupación llevan **el mismo IVA**, para poder facturar por concepto.
8. **Un presupuesto admite versiones nuevas solo mientras el ERP lo tiene en borrador.** Si ya lo mandó al cliente, lanza `PresupuestoBloqueado`. Formación anula entonces su presupuesto y manda uno nuevo que lo sustituye.

**Consecuencia práctica de la regla 3:** si el código del ERP falla, el usuario de formación ve el error al pulsar "Enviar" y en su base de datos no cambia nada. Es lo correcto: no quedan presupuestos "medio enviados".

### 3.3 La interfaz `ServicioGeneral` (órdenes)

```php
interface ServicioGeneral
{
    public function registrarPresupuesto(Documento $presupuesto): string;
    public function registrarPedido(Documento $pedido): PedidoRegistrado;
    public function anular(string $refExterna, string $motivo): void;
}
```

#### `registrarPresupuesto(Documento $presupuesto): string`

Para presupuestos **in company** (para una empresa concreta). Es el que usa tu modelo.

| Caso | Cómo se llama | Qué devuelve o hace el ERP |
|---|---|---|
| **Alta** | `Documento` con `version = 1` y sin `refExterna` | Crea su presupuesto y devuelve **su referencia**, por ejemplo `"PRE-2026-0457"`. Formación la guarda en `presupuesto.ref_erp` |
| **Nueva versión** (se corrigieron líneas) | `Documento` **completo** con `version` + 1 y `refExterna = ref_erp` | Devuelve **la misma referencia** |
| **Alta repetida** (misma referencia y sin `refExterna`) | — | **No duplica**: lanza una excepción |
| **Versión de un presupuesto que ya se mandó al cliente** | — | Lanza **`PresupuestoBloqueado`** |

- La referencia devuelta cabe en **40 caracteres**: por eso `ref_erp` es VARCHAR(40).
- Formación **solo distingue `PresupuestoBloqueado`**. Cualquier otra excepción (cliente desconocido, alta repetida...) deshace la operación y se muestra el error.
- Qué hace formación ante `PresupuestoBloqueado`: llama a `anular()` del presupuesto viejo, lo pone en estado Anulado y crea un presupuesto nuevo con las líneas corregidas. Eso lo programo yo.

Cómo encaja con tu columna `vigente`: al corregir un presupuesto ya enviado, las líneas antiguas pasan a `vigente = 0`, se crean las nuevas, `version` sube en 1 y se manda el documento **completo** otra vez. Solo viajan las líneas con `vigente = 1`.

#### `registrarPedido(Documento $pedido): PedidoRegistrado`

Para **inscripciones en convocatorias abiertas**: un alumno o una empresa compra plazas de un curso abierto, sin presupuesto previo. El ERP crea propuesta y encargo **ya aceptados** de una vez.

- Si quien paga es un **particular sin ficha**, el ERP lo da de alta en `empresas`. Si ya existe una empresa con ese NIF, la **reutiliza** en vez de duplicarla.
- Devuelve `PedidoRegistrado`:
  - `pedidoRef`: la referencia del pedido, por ejemplo `"PED-2026-0101"` (máximo 40 caracteres);
  - `empresaId`: quién paga (la ficha nueva si era un particular).
- El pedido queda pendiente de cobro. Cuando esté cobrado **entero**, el ERP lanza `PedidoPagado`.

> **Con tu modelo actual esto todavía no se usa:** las convocatorias abiertas con alumnos de varias empresas o particulares están en "para más adelante" (punto 7). Te lo explico para que sepas que existe y por qué el contrato tiene `Cliente::particularNuevo` y la unidad `plaza`.

#### `anular(string $refExterna, string $motivo): void`

Anula un presupuesto o un pedido usando **la referencia del ERP** (`ref_erp`). Casos: presupuesto sustituido por otro, curso cancelado, reserva caducada, baja... Si ya estaba cobrado, el reembolso es cosa del ERP.

### 3.4 Los eventos (hechos)

Los eventos son clases sencillas: solo llevan datos. Las fechas viajan como texto.

#### Formación → ERP: hitos del curso

Sirven para que el ERP **facture por hitos** (por ejemplo, un 30 % al empezar y un 70 % al terminar). Formación **solo avisa**: cuánto factura en cada hito y cómo lo reparte lo decide el ERP.

| Evento | Cuándo lo lanza formación | En tu modelo |
|---|---|---|
| `EdicionIniciada` | El curso empieza | `curso.estado_curso_id` pasa a **En curso** |
| `EdicionFinalizada` | El curso termina | `curso.estado_curso_id` pasa a **Finalizado** |
| `EdicionCancelada` | Se cancela, antes de empezar o a medias (el ERP decide qué factura o abona) | `curso.estado_curso_id` pasa a **Cancelado** |

Los tres heredan de `AvisoEdicion` y llevan exactamente los mismos campos:

| Campo | Ejemplo | Qué es |
|---|---|---|
| `edicion` | `"CUR-BACK-2027-01"` | Identificador del grupo que se imparte. En tu modelo, el **curso** |
| `referencia` | `"COT-2026-0001"` | Nuestra referencia del presupuesto |
| `presupuestoRef` | `"PRE-2026-0457"` | La del ERP: tu `presupuesto.ref_erp` |
| `grupo` / `grupos` | `1` / `2` | "Grupo 1 de 2": si el presupuesto cubre varios grupos, cada uno es un curso tuyo |
| `fecha` | `"2027-01-29"` | Cuándo ocurrió, formato `Y-m-d` |

**Por qué el curso no viaja entero:** al ERP no le importan el docente, el aula ni los alumnos. Solo necesita saber **qué facturar y cuándo**. Los datos de ejecución se quedan en formación.

> En tu modelo, un `curso` es ya un grupo concreto con fechas y lugar, que es justo lo que el ERP necesita para los hitos. Por eso basta con las filas de `estado_curso`: no hace falta ningún cambio de estructura.

#### ERP → formación: decisiones del cliente y cobros

**Todos llevan `origen`**, porque el ERP lanza los mismos eventos para auditorías, eventos, catering... **Formación ignora los que no tienen `origen = 'formacion'`.**

| Evento | Cuándo lo lanza el ERP | Campos | Qué hace formación (en sus tablas) |
|---|---|---|---|
| `PresupuestoAceptado` | El cliente acepta (desde `AceptarPropuestaService` de Javier) | `origen`, `referencia`, `presupuestoRef`, `version`, `fecha` (`Y-m-d`) | Comprueba que la referencia es suya y que **`version` es la última que mandó**. Pone el presupuesto en **Aceptado** |
| `PresupuestoRechazado` | El cliente rechaza | Los mismos, más `motivo` (opcional) | Pone el presupuesto en **Rechazado** |
| `PedidoPagado` | Los cobros cubren el pedido **entero** (los cobros parciales no se avisan) | `origen`, `referencia`, `pedidoRef`, `fecha` (`Y-m-d H:i:s`) | Confirma las plazas de la inscripción (cuando existan las convocatorias abiertas) |

**La comprobación de la versión importa.** Si el cliente aceptara una versión antigua, el *listener* de formación **lanza una excepción**. Como todo va en la misma transacción, eso **deshace la aceptación en el ERP**. Así nunca se acepta algo distinto de lo último que mandó formación.

### 3.5 El recorrido completo de un presupuesto

```
 FORMACIÓN (tus tablas)                                 ERP (tablas de Javier)
 ──────────────────────                                 ──────────────────────
 1. Se crea el presupuesto (Borrador) con sus
    líneas vigentes, cada una con precio e IVA.

 2. "Enviar" ── DB::transaction ───────────────────────►  registrarPresupuesto(Documento v1)
                                                          crea propuesta + conceptos + partidas
    ref_erp = "PRE-2026-0457", estado Enviado  ◄────────  devuelve "PRE-2026-0457"

 3. (opcional) Se corrigen líneas:
    las viejas vigente=0, version=2 ──────────────────►  registrarPresupuesto(Documento v2, refExterna)
                                               ◄────────  misma referencia
                                                          …o PresupuestoBloqueado si ya se mandó
                                                          al cliente → anular() + presupuesto nuevo

 4.                                                       El cliente acepta en el ERP
    listener: comprueba versión → Aceptado     ◄────────  evento PresupuestoAceptado(v2)

 5. curso → En curso   ───────────────────────────────►  evento EdicionIniciada → factura hito 1
 6. curso → Finalizado ───────────────────────────────►  evento EdicionFinalizada → factura el resto
```

El envío en el código de formación tendrá esta forma (esquema):

```php
DB::transaction(function () use ($id) {
    $p   = Presupuesto::lockForUpdate()->findOrFail($id);      // evita el doble clic
    $doc = $this->documentos->dePresupuesto($p);                // tus tablas → Documento
    $ref = $this->servicioGeneral->registrarPresupuesto($doc);  // código del ERP, misma transacción
    $p->update(['estado_presupuesto_id' => ENVIADO, 'ref_erp' => $ref]);
});
```

### 3.6 Qué crea el ERP con lo que le mandamos

No lo tienes que programar tú, pero ayuda a entender por qué el documento tiene la forma que tiene:

| Lo que mandamos | Lo que crea el ERP |
|---|---|
| `Documento` de presupuesto | `propuestas` + `propuesta_destinatarios` + `propuesta_versiones` (una copia JSON por versión). Javier registra la relación entre nuestra referencia y la suya en `integracion_formacion_documentos` |
| Cada agrupación | Un concepto: `conceptos_propuesta` |
| Cada `Linea` | Una partida: `partidas_concepto_propuesta`, con `ref_origen`, `porcentaje_iva` y `precio_unitario` con 4 decimales |
| `Cliente` | `empresas.id` (un particular es una fila con el rol 'particular') |
| `anular()` | Estado `cancelada` |

---

## 4. La estructura del documento y de sus líneas

Todo lo que viaja son **DTOs** (*Data Transfer Objects*): clases `final readonly` que solo llevan datos y **se validan al construirse**. Si algo está mal, el objeto no llega a existir y no se manda nada.

```
Documento
├── referencia   "COT-2026-0015"        ← la nuestra
├── version      1
├── cliente      Cliente (empresaId: 7)
├── lineas       [ Linea, Linea, ... ]
├── totalBase    "1480.00"              ← suma de importes sin IVA
├── refExterna   null | "PRE-2026-0457" ← la del ERP, solo en versiones nuevas
└── origen       "formacion"
```

### 4.1 `Documento`

| Campo | Tipo | Ejemplo | Qué es |
|---|---|---|---|
| `referencia` | string | `"COT-2026-0015"` | **Nuestra** referencia. Presupuesto: `COT-…`; inscripción: `INS-…` |
| `version` | int | `1` | Sube en cada corrección de un presupuesto. Un pedido es siempre 1 |
| `cliente` | `Cliente` | | Quién paga ([4.2](#42-cliente)) |
| `lineas` | list<`Linea`> | | Las líneas vigentes |
| `totalBase` | string | `"1480.00"` | Suma de los importes **sin IVA**, para cuadrar |
| `refExterna` | ?string | `"PRE-2026-0457"` | La referencia del ERP. **Solo** en una versión nueva |
| `origen` | string | `"formacion"` | Fijo |

**Comprobaciones al construirlo:**
- la suma de los importes de las líneas es exactamente `totalBase` (se compara en céntimos enteros, nunca con `float`);
- ninguna agrupación mezcla dos IVA distintos.

### 4.2 `Cliente`

Se construye con uno de dos métodos (el constructor es privado):

| Método | Cuándo | Qué lleva |
|---|---|---|
| `Cliente::existente(int $empresaId)` | Empresa, o particular que ya tiene ficha | Solo el `empresas.id` del ERP. **Es el que usa tu modelo**: sale de `cliente.empresa_id` (cambio B3) |
| `Cliente::particularNuevo($nombre, $nif, $email, $direccion)` | Particular que compra por primera vez (solo en pedidos) | Sus datos; el ERP le crea la ficha en `empresas` |

### 4.3 `Linea`

| Campo | Formato | Ejemplo | Qué es |
|---|---|---|---|
| `ref` | `{referencia}/{n}` | `"COT-2026-0015/3"` | Identifica la línea, para que el ERP la cite en una factura parcial |
| `agrupacion` | list<string> | `["Prevención de riesgos laborales"]` | El concepto del ERP, por niveles ([4.5](#45-agrupación-e-iva)) |
| `concepto` | string | `"Docencia PRL"` | El texto de la línea |
| `unidad` | lista cerrada | `"hora"` | En qué se mide la cantidad ([4.4](#44-unidades)) |
| `cantidad` | hasta 2 decimales | `"20"`, `"7.50"` | Cuántas unidades |
| `precioUnitario` | **exactamente 4** decimales | `"50.0000"` | Precio de una unidad, sin IVA |
| `importe` | **exactamente 2** decimales | `"1000.00"` | `cantidad × precioUnitario`, redondeado a céntimos |
| `iva` | código | `"EXENTO_FORM"` | Código del tipo de IVA (`tipo_iva.codigo`) |
| `porcentajeIva` | 1-2 cifras + 2 decimales | `"0.00"`, `"21.00"` | El porcentaje. Viaja copiado porque **el ERP no tiene tabla de IVA** |

**Lo que no lleva nunca:** coste, margen, ids internos (`servicio_id`, `curso_id`...).

### 4.4 Unidades

La unidad **solo dice en qué se mide la cantidad** ("20 **h** × 50 €"). Como los precios se escriben a mano, no calcula nada.

| Valor | Se cuenta por | Ejemplo | ¿En tu `servicio`? |
|---|---|---|---|
| `hora` | horas | docencia, aula por horas | Sí |
| `dia` | días o jornadas | conserjería, aula por jornada | Sí |
| `alumno` | alumnos | manual, diploma | Sí |
| `alumno_hora` | alumno y hora | plataforma online | Sí |
| `alumno_dia` | alumno y día | coffee break, comida | Sí |
| `grupo` | grupos o aulas | licencia, kit de aula | Sí |
| `ud` | unidades sueltas o importe fijo | transporte, gestión | Sí |
| `plaza` | plazas de una convocatoria abierta | inscripción | **Todavía no:** llegará con las convocatorias abiertas |

**Se guardan exactamente esos textos**, porque son los que acepta el ERP. Si un mismo servicio se cuenta de dos formas (un aula por horas o por jornada), son dos servicios: "Aula (hora)" y "Aula (jornada)".

### 4.5 Agrupación e IVA

- La **agrupación** es la "carpeta" de la línea: un array de niveles. En el ERP, cada agrupación distinta es **un concepto** de la propuesta, y sus líneas son **las partidas**.
- Con tu modelo, la construyo en el código a partir de `curso.nombre`:
  - líneas del curso: `["Prevención de riesgos laborales"]`;
  - líneas con un IVA distinto del resto: `["Prevención de riesgos laborales", "Servicios aparte (IVA 10 %)"]`.
  - Cuando haya `modulo_id` en la línea ("para más adelante", punto 5), se podrá agrupar por módulo: `["Curso X", "Módulo: Y"]`.
- **Regla: un solo IVA por agrupación.** El ERP factura por conceptos, y un concepto con dos IVA no se puede facturar limpio. Por eso el coffee break (10 %) no va en la carpeta del curso (exento): va en "Servicios aparte". **No necesitas ninguna columna para esto:** lo resuelve el código, y `Documento` lo comprueba.

Tipos de IVA de ejemplo (**hay que confirmarlos con la asesoría**):

| `codigo` | `nombre` | `porcentaje` |
|---|---|---|
| `EXENTO_FORM` | Exento (formación) | 0.00 |
| `GENERAL` | General | 21.00 |
| `REDUCIDO` | Reducido | 10.00 |

### 4.6 Formatos del dinero

**Nunca `float`.** Un `float` guarda 0,1 como 0,1000000000000000055…, y en dinero eso acaba en céntimos perdidos. Por eso:

| Dónde | Cómo |
|---|---|
| En la base de datos | `DECIMAL` (precio `DECIMAL(10,2)` en tu modelo; el ERP ya usa `DECIMAL(12,4)` en sus partidas) |
| En el contrato | Texto con decimales fijos: cantidad hasta 2, precio 4, importes 2, porcentaje 2 |
| En Laravel | Cast `decimal:2` / `decimal:4`, que devuelve **texto**, no número |
| En PHP, al operar | Céntimos enteros o `bcmath`, nunca `*` sobre floats |

Con tu modelo, el código formatea al construir la línea: `cantidad` INT `20` → `"20"`; `precio_unitario` `50.00` → `"50.0000"`.

### 4.7 Ejemplo completo

Presupuesto 15 · Cliente Demo Uno SL (`empresas.id = 7`) · Curso "Prevención de riesgos laborales" (20 h, 15 alumnos):

| Agrupación | Concepto | Unidad | Cantidad | Precio | Importe | IVA |
|---|---|---|---|---|---|---|
| Prevención de riesgos laborales | Docencia PRL | hora | 20 | 50,0000 | 1.000,00 | Exento (0 %) |
| Prevención de riesgos laborales | Aula | hora | 20 | 9,0000 | 180,00 | Exento (0 %) |
| Prevención de riesgos laborales | Manual PRL | alumno | 15 | 8,0000 | 120,00 | Exento (0 %) |
| … > Servicios aparte (IVA 10 %) | Coffee break | alumno_dia | 45 | 4,0000 | 180,00 | Reducido (10 %) |
| | | | | | **1.480,00** | |

Así viaja (como JSON, que es como queda registrado):

```json
{
  "referencia": "COT-2026-0015",
  "version": 1,
  "cliente": { "empresaId": 7 },
  "totalBase": "1480.00",
  "refExterna": null,
  "origen": "formacion",
  "lineas": [
    { "ref": "COT-2026-0015/1", "agrupacion": ["Prevención de riesgos laborales"],
      "concepto": "Docencia PRL", "unidad": "hora", "cantidad": "20",
      "precioUnitario": "50.0000", "importe": "1000.00", "iva": "EXENTO_FORM", "porcentajeIva": "0.00" },
    { "ref": "COT-2026-0015/2", "agrupacion": ["Prevención de riesgos laborales"],
      "concepto": "Aula", "unidad": "hora", "cantidad": "20",
      "precioUnitario": "9.0000", "importe": "180.00", "iva": "EXENTO_FORM", "porcentajeIva": "0.00" },
    { "ref": "COT-2026-0015/3", "agrupacion": ["Prevención de riesgos laborales"],
      "concepto": "Manual PRL", "unidad": "alumno", "cantidad": "15",
      "precioUnitario": "8.0000", "importe": "120.00", "iva": "EXENTO_FORM", "porcentajeIva": "0.00" },
    { "ref": "COT-2026-0015/4", "agrupacion": ["Prevención de riesgos laborales", "Servicios aparte (IVA 10 %)"],
      "concepto": "Coffee break", "unidad": "alumno_dia", "cantidad": "45",
      "precioUnitario": "4.0000", "importe": "180.00", "iva": "REDUCIDO", "porcentajeIva": "10.00" }
  ]
}
```

En el ERP esto se convierte en una propuesta con **dos conceptos** (el curso, exento, con 3 partidas; los servicios aparte, al 10 %, con 1 partida).

### 4.8 De tus tablas a cada campo

Con los cambios A y B hechos, cada dato sale de aquí. **Esta consulta y la construcción del `Documento` las programo yo**; tú solo necesitas que las columnas existan.

| Campo del contrato | Sale de | Cómo |
|---|---|---|
| `Documento.referencia` | `presupuesto.numero` | El código lo formatea (por ejemplo `COT-2026-0015`) |
| `Documento.version` | `presupuesto.version` | B4 |
| `Documento.refExterna` | `presupuesto.ref_erp` | Solo si `version > 1` (B4) |
| `Documento.cliente` | `cliente.empresa_id` | `Cliente::existente(...)` (B3) |
| `Documento.totalBase` | Suma de importes | Calculado |
| Qué líneas viajan | `linea_presupuesto.vigente = 1` | Tal cual |
| `Linea.ref` | Referencia + número de orden | Calculado |
| `Linea.agrupacion` | `curso.nombre` (vía `linea_presupuesto.curso_id`) + IVA | Calculado ([4.5](#45-agrupación-e-iva)) |
| `Linea.concepto` | `linea_presupuesto.detalle` o `servicio.nombre` | Tal cual |
| `Linea.unidad` | `servicio.unidad` | B2 |
| `Linea.cantidad` | `linea_presupuesto.cantidad` | Tal cual |
| `Linea.precioUnitario` | `linea_presupuesto.precio_unitario` | Escrito a mano; formateado a 4 decimales |
| `Linea.importe` | cantidad × precio | Calculado, redondeado a 2 |
| `Linea.iva` / `porcentajeIva` | `tipo_iva.codigo` / `tipo_iva.porcentaje` | B1 |
| Hitos (`AvisoEdicion`) | `curso` + su `estado_curso_id` | Filas iniciales del apartado C |
| Respuestas del ERP | `estado_presupuesto_id` | Filas iniciales del apartado C |

---

## 5. Herramientas para trabajar por separado: simulador y stub

Formación y el ERP se desarrollan a la vez, y cada parte necesita probar su código **sin esperar a la otra**. Para eso hay dos **dobles de prueba** (piezas falsas que sustituyen a una real), uno para cada sentido:

```
   SIMULADOR (driver)                       STUB (fake)
   sustituye a QUIEN LLAMA                  sustituye a QUIEN RESPONDE

   [simulador]  ──llama──►  [ERP real]      [formación real]  ──llama──►  [stub del ERP]
   hace de formación                        hace de ERP
   → prueba el código de Javier             → prueba el código de formación
```

### El simulador: hace de formación ante el ERP

**Para qué sirve:** que Javier pruebe su implementación de `ServicioGeneral` y sus eventos **antes** de que el módulo real de formación exista en su repositorio. **Ya está copiado en su repositorio** (`entrega_erp/` en el nuestro). Instrucciones completas en `entrega_erp/LEEME.md`.

Qué contiene:

| Ruta (en el ERP) | Qué es | ¿Se queda? |
|---|---|---|
| `app/Contratos/ServicioGeneral/` | El contrato: interfaz, DTOs, excepción y eventos | **Sí, para siempre** |
| `app/Simulador/Formacion/` | El simulador y sus documentos de ejemplo (`documentos/*.json`) | No |
| `app/Console/Commands/SimularFormacion.php` | El comando `php artisan formacion:simular` | No |
| `app/Listeners/ComprobarEventosDelErp.php` | Hace de formación al **recibir** los eventos del ERP | No |
| `tests/Feature/ContratoFormacionTest.php` | Pruebas de contrato dentro de `php artisan test` | No |

Cómo se usa:

```bash
php artisan formacion:simular --deshacer   # prueba completa sin dejar nada en la BD
```

```bash
php artisan formacion:simular              # lo mismo, pero se queda (para verlo en la interfaz del ERP)
```

```bash
php artisan formacion:simular registro     # qué se ha mandado y qué eventos han llegado
```

Escenarios: `todo` (por defecto), `presupuesto`, `minimo`, `pedido`, `anular`, `hitos`, `cancelacion` y `bloqueo`. Opciones: `--empresa=<id>`, `--ref=<referencia del ERP>` y `--deshacer`. Todo lo que inventa empieza por `SIM-`, para poder encontrarlo y borrarlo.

**Para ti es útil** porque, en tu copia local del ERP, `php artisan formacion:simular` te enseña en sus pantallas cómo queda un presupuesto de formación (propuesta, conceptos y partidas). Los JSON de `app/Simulador/Formacion/documentos/` son documentos reales, con el formato de la [sección 4](#4-la-estructura-del-documento-y-de-sus-líneas).

> ⚠️ **Trampa conocida.** El *listener* del simulador (`ComprobarEventosDelErp`, con `ESTRICTO = true`) lanza una excepción ante **cualquier** evento con `origen = 'formacion'` cuya referencia no haya mandado el simulador. Cuando formación empiece a mandar **presupuestos reales**, una aceptación de esos presupuestos se desharía. Por eso el PR que empiece a mandar documentos reales tiene que retirar ese *listener* (o el simulador entero), acordándolo con Javier. **Tu PR de migraciones y modelos no manda nada, así que no le afecta.**

### El stub: hace de ERP ante formación

**Para qué sirve:** probar el código de formación (tu modelo, la consulta que construye el `Documento`, los cambios de estado) **sin depender del estado ni de los fallos del ERP**. Es una implementación de `ServicioGeneral` que devuelve referencias inventadas.

Hay dos versiones en nuestro repositorio:

| Fichero | Qué hace | Cuándo usarlo |
|---|---|---|
| `herramientas/verificacion_erp/ErpFalso.php` | Implementa `ServicioGeneral` dentro de Laravel. Guarda su estado en la caché, devuelve `PRE-FALSO-n` / `PED-FALSO-n`, rechaza altas repetidas y clientes que no están en `empresas`, y lanza `PresupuestoBloqueado` si el presupuesto se "mandó al cliente" | Pruebas de Laravel |
| Clase anónima en `herramientas/prueba_contrato.php` | Lo mismo, en versión mínima y sin Laravel ni base de datos | Probar el contrato a mano con `php herramientas/prueba_contrato.php` |

Cómo se usa en una prueba de Laravel: se le dice al contenedor que entregue el stub en vez de la implementación de Javier.

```php
$this->app->bind(\App\Contratos\ServicioGeneral\ServicioGeneral::class, \App\Verificacion\ErpFalso::class);
```

Los **eventos** no necesitan stub: en las pruebas se lanzan a mano (`event(new PresupuestoAceptado(...))`) o se interceptan con `Event::fake()`.

### Herramientas sin Laravel ni base de datos

```bash
php herramientas/prueba_contrato.php     # el contrato con el stub mínimo
```

```bash
php herramientas/prueba_simulador.php    # el simulador contra un ERP falso que cumple y otro que no; debe terminar en "TODO CORRECTO"
```

> Los ficheros de `entrega_erp/app/Contratos/` se **generan** desde `contrato_servicio_general.php` con `php herramientas/partir_contrato.php`. No se editan a mano. Si algo del contrato no te encaja, se cambia en el fichero fuente, se regenera y se le pasa a Javier.

---

## 6. Cómo meter tu modelo en el ERP, paso a paso

El orden es **issue → rama → migraciones → modelos → semillas y pruebas → push → Pull Request**.

### 6.1 Normas del repositorio del ERP

Son las del equipo, en `REPARTO_TRABAJO_ERP.md` (§5 y §8 del repositorio del ERP):

- **Nada de push directo a `main`:** rama + Pull Request con **al menos un revisor**.
- **Los cambios en modelos compartidos y en migraciones se anuncian antes.**
- **El esquema se comparte como migraciones de Laravel, no como volcados** SQL ni scripts de Workbench.
- **No se modifican migraciones ya compartidas:** si algo cambia, se crea una migración nueva.
- **Cada PR dice qué cambia, cómo probarlo y si requiere migraciones.**
- **Las tareas se registran con la plantilla de issue de §8:** objetivo, responsable, archivos y criterios de aceptación.
- **PR pequeños y frecuentes**, no uno enorme al final.

### 6.2 Paso 0: decisiones previas (antes de escribir código)

Hay que cerrarlas **en la issue, con Javier**, porque condicionan todas las migraciones:

1. **¿Qué formación se queda?** Javier no ha retirado la formación antigua del ERP: entre el 17 y el 19 de noviembre la **amplió** (centros, docentes por edición, asistencias por sesión, documentos). Choca con tu modelo:

   | En el ERP | En tu modelo |
   |---|---|
   | `cursos`, `ediciones_curso` | `curso` |
   | `inscripciones_edicion`, `participantes_curso` | `matriculacion` |
   | `edicion_docente` | `contrato_docencia` |

   Su formación tiene cosas que la tuya aún no tiene (sesiones con calendario, asistencias, centros, documentos, calificaciones). Opciones: se queda la tuya y él retira la suya; se queda la suya; o se fusionan. **Sin esta decisión no se puede migrar nada.**

2. **¿Usamos las tablas comunes del ERP en vez de las tuyas?** Tu modelo duplica tablas que el ERP ya tiene:

   | Tu tabla | Su tabla | Propuesta |
   |---|---|---|
   | `cliente` | `empresas` | Usar `empresas`: es el maestro de clientes y el que identifica al cliente en el contrato |
   | `usuario` | `users` / `usuarios` | Usar la suya: así funciona el login de Laravel (y se resuelven los problemas de `usuario` del punto 8) |
   | `rol_usuario` | `roles_acceso` | Usar la suya |
   | `empleado` (docentes) y `alumno` | `personas` (internos y externos, con `coste_hora`) | A decidir: o se enlazan con `personas` o se quedan como tablas propias de formación |

3. **Nombres de las tablas.** El ERP las nombra **en plural** (`empresas`, `cursos`, `propuestas`) y tu modelo en singular. Hay que elegir una convención. Si se pasa al plural, **`curso` → `cursos` choca de nombre** con la tabla que ya existe en el ERP (salvo que él la retire). Otra posibilidad es un prefijo común para las tablas de formación.

4. **`presupuesto` frente a `propuestas`.** Tu `presupuesto` no es el presupuesto del ERP: es lo que formación prepara y **manda** al ERP, que lo convierte en su `propuesta`. Conviene que el nombre no se confunda con los suyos (en mi diseño de referencia se llamaba `cotizaciones`).

### 6.3 Paso 1: la issue

En el repositorio del ERP, con la plantilla de §8. Un borrador:

> **Título:** Formación: modelo de datos (migraciones y modelos Eloquent)
>
> **Objetivo:** incorporar al ERP las tablas del módulo de formación (`Jorge_modelo.sql`, con los cambios A1, A2, B1-B4) como migraciones de Laravel, con sus modelos Eloquent y datos iniciales. No incluye pantallas ni la llamada al ERP.
>
> **Responsable:** Jorge (revisa: Javier).
>
> **Decisiones previas:** las cuatro de 6.2 (qué formación se queda; tablas comunes; nombres; nombre de `presupuesto`).
>
> **Archivos:** `database/migrations/2026_…_formacion_*.php`, `app/Models/…`, `database/seeders/…`, `tests/Feature/…`.
>
> **Criterios de aceptación:**
> - `php artisan migrate:fresh --seed` funciona en MySQL y la batería de pruebas pasa en SQLite.
> - Se puede guardar un curso con tildes y un presupuesto sin indicar el id.
> - Las claves foráneas a `empresas` y `users` funcionan.
> - Existen las filas iniciales de `tipo_iva`, `estado_presupuesto` y `estado_curso`.
> - Las pruebas que ya pasaban siguen pasando.

### 6.4 Paso 2: la rama

```bash
git switch main
```

```bash
git pull
```

```bash
git switch -c formacion/modelo-datos
```

(El nombre de la rama es una sugerencia; si el equipo usa otra convención, se sigue la suya.)

### 6.5 Paso 3: las migraciones

Tu script de Workbench **no entra tal cual**: hay que reescribirlo como migraciones de Laravel (`php artisan make:migration create_…_table`). Lo que hay que vigilar:

**Orden de creación (por las claves foráneas).** Una tabla solo puede apuntar a otra que ya exista:

1. Tablas sin dependencias: `tipo_iva`, `estado_presupuesto`, `estado_curso`, `estado_matricula`, `perfil_empleado`, `servicio`.
2. `curso` → `modulo` → `material`.
3. `presupuesto` (apunta a `empresas` y `users` del ERP, que ya existen) → `linea_presupuesto` (apunta a `presupuesto`, `servicio`, `curso` y `tipo_iva`).
4. Docentes y alumnos (según lo decidido en 6.2) → `contrato_docencia`, `matriculacion`.

Las migraciones se ejecutan por el orden de la fecha del nombre del fichero: ponles fechas en ese orden.

**Traducción de tipos de Workbench a Laravel:**

| En tu SQL | En la migración | Ojo |
|---|---|---|
| `INT UNSIGNED AUTO_INCREMENT` (PK) | `$table->id()` | Crea **BIGINT UNSIGNED**: las claves foráneas que apunten a esta tabla deben ser del mismo tipo (`foreignId`) |
| FK a otra tabla | `$table->foreignId('curso_id')->constrained('curso')` | El tipo de la FK **tiene que coincidir** con el de la PK, o MySQL rechaza la clave |
| `TINYINT(2)` (tablas de estados) | `$table->unsignedTinyInteger('id')->primary()` y `unsignedTinyInteger('estado_…_id')` en la FK | Sin autoincremento: los ids los fija la semilla |
| `DECIMAL(10,2)` | `$table->decimal('precio_unitario', 10, 2)` | Nunca `float()` ni `double()` |
| `VARCHAR(45) CHARACTER SET 'ascii'` | `$table->string('nombre', 150)` | Sin juego de caracteres propio (A1) |
| `TINYINT` booleano (`vigente`, `activo`) | `$table->boolean('vigente')` | |
| `COMMENT` | `->comment('…')` | Conviene mantenerlos |
| `VISIBLE` en los índices | (desaparece) | Es solo de MySQL; Laravel no lo usa |
| `created_at` / `updated_at` | `$table->timestamps()` | En las tablas que no los tienen, o se añaden o el modelo lleva `$timestamps = false` |
| `persona_id_created` / `_updated` | `foreignId(...)->nullable()` | Decidir a qué tabla apuntan (`users`) |

**SQLite.** La batería de pruebas del ERP corre en **SQLite en memoria**. Las migraciones tienen que funcionar también ahí, así que no metas SQL específico de MySQL (`DB::statement` con sintaxis de MySQL, juegos de caracteres por columna...).

**La unidad del servicio (B2).** Si es una columna con lista cerrada, en Laravel queda como `$table->enum('unidad', ['hora','dia','alumno','alumno_hora','alumno_dia','grupo','ud'])` o como `string` validado en el modelo. Si es una tabla de unidades al estilo de tus estados, su columna de texto debe guardar **exactamente** esos valores.

**`down()`.** Cada migración debe poder deshacerse (`Schema::dropIfExists(...)`), en orden inverso.

Comprobación local:

```bash
php artisan migrate:fresh --seed
```

> Hazlo en tu copia local del ERP o en una base de datos desechable, **nunca con datos que te importen**: `migrate:fresh` borra todas las tablas.

### 6.6 Paso 4: las entidades (modelos Eloquent)

Un modelo por tabla (`php artisan make:model …`). Lo que hay que tener en cuenta:

- **Nombre de tabla.** Eloquent supone el plural en inglés (`Curso` → `cursos`). Si las tablas se quedan en singular, cada modelo necesita `protected $table = 'curso';`.
- **`$fillable`** con las columnas que se rellenan desde formularios.
- **Casts del dinero:** `'precio_unitario' => 'decimal:2'` (devuelve texto, nunca `float`), `'vigente' => 'boolean'`, fechas con `'date'` / `'datetime'`.
- **Relaciones**, por ejemplo:

  ```php
  // Presupuesto
  public function lineas()  { return $this->hasMany(LineaPresupuesto::class); }
  public function empresa() { return $this->belongsTo(Empresa::class); }      // modelo del ERP
  public function estado()  { return $this->belongsTo(EstadoPresupuesto::class, 'estado_presupuesto_id'); }

  // LineaPresupuesto
  public function presupuesto() { return $this->belongsTo(Presupuesto::class); }
  public function servicio()    { return $this->belongsTo(Servicio::class); }
  public function curso()       { return $this->belongsTo(Curso::class); }
  public function tipoIva()     { return $this->belongsTo(TipoIva::class); }
  ```

  Comprueba cómo se llama el modelo de `empresas` en el ERP y úsalo; **no crees otro** para la misma tabla.
- **Scope útil:** `scopeVigentes($q)` → `$q->where('vigente', true)`, porque solo viajan las líneas vigentes.
- **Constantes de estado** (`EstadoPresupuesto::ENVIADO = 2`...), para no escribir números sueltos en el código.
- **Nada de lógica del contrato en los modelos:** construir el `Documento`, llamar al ERP y escuchar los eventos va en servicios y *listeners* aparte (eso lo hago yo).

### 6.7 Paso 5: semillas y pruebas

- **Semillas** (`database/seeders/`) con las filas fijas: `tipo_iva`, `estado_presupuesto`, `estado_curso`, `estado_matricula`. Regístralas en `DatabaseSeeder`.
- **Factories** para crear cursos, servicios, presupuestos y líneas de prueba.
- **Pruebas mínimas** (`tests/Feature/`):
  - se guarda un curso con tildes;
  - se crea un presupuesto sin indicar el id, con sus líneas, y la relación `lineas()` las devuelve;
  - una línea sin `tipo_iva_id` no se puede guardar;
  - un presupuesto con un `empresa_id` inexistente falla por la clave foránea.
- **Toda la batería** tiene que seguir como estaba:

  ```bash
  php artisan test
  ```

  En la revisión de noviembre había **una prueba que ya fallaba antes de tocar nada** (`ConsultoriaAbiertaTest` › "dos empresas deciden independientemente..."). Si sigue fallando, no es culpa tuya: indícalo en el PR.

### 6.8 Paso 6: push y Pull Request

```bash
git push -u origin formacion/modelo-datos
```

En el PR (enlazado a la issue):
- **Qué cambia:** tablas nuevas, modelos y semillas.
- **Cómo probarlo:** `php artisan migrate:fresh --seed` y `php artisan test`.
- **Requiere migraciones:** sí.
- **Revisor:** Javier, como mínimo.

Antes de pedir revisión, **anuncia el cambio** al equipo (regla de los modelos compartidos).

### 6.9 Lo que viene después (no es tu PR)

El plan es de PR pequeños:

| PR | Qué | Quién |
|---|---|---|
| 1 | **Migraciones y modelos** | Tú |
| 2 | Envío de presupuestos: tus tablas → `Documento` → `registrarPresupuesto()`, con `anular()` y `PresupuestoBloqueado`. Aquí se retira el *listener* del simulador | Yo |
| 3 | *Listeners* de los eventos del ERP (`PresupuestoAceptado`, `PresupuestoRechazado`) y lanzamiento de los hitos al cambiar `estado_curso` | Yo |
| 4 | Pantallas Blade | A repartir |

Al final se borra el simulador entero; solo se queda `app/Contratos/ServicioGeneral/`. `ContratoFormacionTest` se adapta para probar el código real.

---

## 7. Choques con el ERP y claves foráneas

**Claves foráneas hacia tablas del ERP**

| Columna | Apunta a | Notas |
|---|---|---|
| `presupuesto.empresa_id` (o `cliente.empresa_id` si `cliente` se queda) | `empresas.id` | **Imprescindible.** Es el cliente del contrato. Formación la **lee**, nunca escribe |
| `presupuesto.usuario_id` | `users.id` (o `usuarios.id`, según el ERP) | Si se usa su tabla de usuarios |
| `persona_id_created` / `persona_id_updated` | `users.id` | Nullable |
| Docentes (`contrato_docencia.empleado_id`) y alumnos | `personas.id` | Solo si se decide enlazar con `personas` (6.2) |

**Tipos.** Antes de crear cada clave foránea, mira en la migración del ERP el tipo de la columna destino. Si `empresas.id` se creó con `$table->id()`, es **BIGINT UNSIGNED**, y tu columna también tiene que serlo (`foreignId`). Un `INT UNSIGNED` apuntando a un `BIGINT UNSIGNED` hace fallar la migración en MySQL.

**Choques de nombre o de concepto**

| Choque | Riesgo |
|---|---|
| `curso` / `cursos` | Si pasas a plural, choca con la `cursos` del ERP |
| `matriculacion` / `inscripciones_edicion`, `participantes_curso` | Dos formas de guardar lo mismo |
| `contrato_docencia` / `edicion_docente` | Ídem |
| `cliente` / `empresas` | Clientes repetidos en dos tablas |
| `usuario`, `rol_usuario` / `users`, `roles_acceso` | Dos sistemas de usuarios |
| `empleado`, `alumno` / `personas` | Personas repetidas |
| `presupuesto` / `propuestas` | Confusión de nombres: el tuyo es lo que se manda, el suyo lo que se factura |

**Puntos de "para más adelante" que conviene adelantar** ahora que se escriben las migraciones (cuesta lo mismo y evita una migración extra):
- `presupuesto.numero` **único** (índice `unique`): nuestra referencia no puede repetirse, o el ERP rechazará el alta.
- **Fechas opcionales en `curso`** (`nullable`), para poder presupuestar antes de fijar fechas.
- **Cantidades con 2 decimales** (`decimal(10,2)`) y **precios con 4** (`decimal(12,4)`), como el contrato y el ERP.
- **`porcentaje_iva` copiado en la línea**, para que un cambio de tipo no altere presupuestos antiguos.
- **`modulo_id` en la línea** (nullable), para agrupar por módulo.

Son sugerencias: decide tú con Javier cuáles entran en este PR.

---

## 8. Lo que no se hace nunca

- **Escribir en las tablas del ERP** (salvo lo que el propio ERP haga con lo que le mandamos). `empresas` solo se lee.
- **Mandar costes o márgenes** al ERP.
- **Usar `float` para dinero**, ni en la base de datos ni en PHP.
- **Mezclar dos IVA** en la misma agrupación.
- **Editar a mano** `app/Contratos/ServicioGeneral/`: se genera desde `contrato_servicio_general.php`.
- **Modificar una migración ya compartida:** se hace otra nueva.
- **Push directo a `main`.**
- **Probar con datos que importan.** Todo en bases desechables (en nuestro repo, el MySQL de Laragon arrancado aparte en el puerto 3399: receta en `CONTEXTO.md` §11).
- **Volver a proponer** lo descartado (`CONTEXTO.md` §12): presupuestos y facturas dentro de formación, líneas sin precio, colas o reintentos, escribir directamente en las tablas del ERP.

---

## 9. Preguntas abiertas

| # | Pregunta | Con quién |
|---|---|---|
| 1 | ¿Qué formación se queda: la tuya o la que Javier ha ampliado? | Javier y tú |
| 2 | ¿Se usan `empresas`, `users` y `personas` del ERP en vez de `cliente`, `usuario`, `empleado` y `alumno`? | Javier y tú |
| 3 | ¿Tablas en plural, con prefijo, o en singular? | Equipo |
| 4 | Tipos y porcentajes de IVA reales | Asesoría |
| 5 | ¿Quién cambia el estado del curso (y lanza los hitos): el coordinador con un botón o un proceso programado? | Equipo |
| 6 | Al aceptar un presupuesto, el ERP crea un proyecto y un trabajo por concepto. ¿Debe hacerlo también con los de formación? | Javier |
| 7 | Convocatorias abiertas (alumnos de varias empresas y particulares): cuándo se modelan | Tú y yo |

---

## 10. Dónde está cada cosa

En nuestro repositorio, `plan_consenso`:

| Fichero | Qué es |
|---|---|
| `contrato_servicio_general.php` | **El contrato**, entero en un fichero, con todas las reglas comentadas. Es la fuente |
| `entrega_erp/` | Lo que se entregó a Javier: contrato partido y simulador. Instrucciones en `entrega_erp/LEEME.md` |
| `herramientas/verificacion_erp/ErpFalso.php` | El stub del ERP para pruebas de Laravel |
| `herramientas/prueba_contrato.php`, `prueba_simulador.php` | Pruebas sin Laravel ni base de datos |
| `PETICION_CAMBIOS_JORGE.md` | Los cambios que te pedí, con su porqué |
| `CONTEXTO.md` | Reglas de negocio, decisiones, estado del ERP, cómo se prueba (§6 integración, §7 el ERP por dentro, §10 próximos pasos) |
| `EXPLICACION_2.md` | Interfaz frente a eventos y del modelo a las líneas, explicado en sencillo |
| `modelo_presupuestos.sql` | Mi diseño de referencia (más completo); **el modelo del grupo es el tuyo** |

En el repositorio del ERP (`campusedx/ERP_consultoria`): `app/Contratos/ServicioGeneral/` (contrato), `app/Services/Integraciones/ServicioGeneralErp.php` (su implementación), la migración `2026_11_19_100000_integracion_servicio_general_formacion` y `REPARTO_TRABAJO_ERP.md` (normas del equipo).

> El estado del ERP que describo aquí es el de la revisión del 20 de noviembre. Si Javier ha cambiado algo desde entonces, manda lo que haya en su repositorio.

---

## 11. Glosario rápido

| Término | Significado |
|---|---|
| **Contrato** | El conjunto de clases compartidas (interfaz, DTOs, eventos) que fija cómo hablan formación y el ERP |
| **Interfaz** | Lista de métodos que una clase promete tener, sin decir cómo los hace. `ServicioGeneral` |
| **DTO** | Objeto que solo lleva datos, sin lógica: `Documento`, `Linea`, `Cliente`, `PedidoRegistrado` |
| **Evento** | Aviso de que "ha pasado algo"; quien lo lanza no sabe quién lo escucha |
| **Listener** | Clase que reacciona a un evento y actualiza **sus** tablas |
| **Contenedor de servicios** | La pieza de Laravel que decide qué clase entregar cuando se pide una interfaz (`$this->app->bind(...)`) |
| **Presupuesto (formación)** | Lo que formación prepara y manda. En el ERP se convierte en **propuesta** |
| **Pedido** | Compra directa de plazas en una convocatoria abierta, ya aceptada |
| **Agrupación** | Carpeta de líneas; en el ERP, un **concepto**. Un solo IVA |
| **Partida** | Una línea dentro de un concepto del ERP |
| **Versión** | Cada envío completo corregido de un mismo presupuesto |
| **Hito** | Inicio, fin o cancelación de un curso, que el ERP usa para facturar |
| **Snapshot** | Las líneas enviadas son una copia: no cambian aunque cambie el catálogo |
| **Simulador (driver)** | Doble de prueba que sustituye a quien **llama** (hace de formación) |
| **Stub (fake)** | Doble de prueba que sustituye a quien **responde** (hace de ERP) |

Si algo no encaja con cómo lo tenías pensado, lo hablamos. Un saludo.
