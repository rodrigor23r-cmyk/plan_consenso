# Para Jorge: siguientes pasos del módulo de formación (2026-12-03)

Hola, Jorge. Tu modelo ya está en `main` (#155). La solución completa y sus razones están en `2026-12-03_formacion_erp_solucion.md`. Aquí van tus tareas, en orden. Eres el dueño del módulo: los detalles de implementación los decides tú. Esto es un esbozo.

**Regla general:** usa los servicios de Javier y de Rodrigo, pero **no cambies su código**. Si necesitas algo de ellos, se lo pides.

## Etapa 1: ya, sin esperar a nadie

**Paso a paso, con el código completo y probado, en `2026-12-03_jorge_primeros_pasos.md`:**
- **PR 1:** el punto 1.2;
- **PR 2:** los puntos 1.1, 1.3 y 1.4;
- **PR 3:** el punto 1.5. Tiene una **versión mínima** en `2026-12-03_jorge_plantilla_minima.md`: una sola PR, que no depende de las otras dos. Si vais justos de tiempo, empezad por esa.

### 1.1 Casts del dinero
La #155 entró con `'precio_unitario' => 'float'` y `'cantidad' => 'float'` en `LineaOferta`. Cámbialos a `'decimal:2'`, como hace el ERP en `RecursoPropuesta` o `Espacio`. En `ContratoDocencia` y `Material` pasa lo mismo, pero esas tablas se retiran en el punto 1.3.

### 1.2 Fase 1: catálogos en una migración
Una migración con los datos de tu seeder (sin el 5 %) y borrar el seeder. Ese documento sustituye al de la fase 1 del 2-dic y añade una transacción que faltaba.

### 1.3 Retirar `material` y `contrato_docencia`
**Se ha decidido que los recursos se gestionan en el ERP:** aulas, almacén, compras, contrataciones externas y gastos. Tus dos tablas duplicarían eso. Están vacías, así que:
- una migración que las borre (`dropIfExists`), con un `down()` que las vuelva a crear igual que la #155;
- borrar los modelos `Material` y `ContratoDocencia`, y las relaciones `materials()` y `contrato_docencia()` de `CursoEdicion`.

**Formación se queda con lo suyo:** catálogo, ediciones, alumnos, matrículas y, más adelante, asistencias y diplomas.

### 1.4 Dos columnas nuevas (otra migración)
- `linea_oferta.por_consumo` (`boolean`, por defecto `false`): la línea se factura según la cantidad real (por ejemplo, manuales por alumno).
- `oferta.oferta_origen_id` (`unsignedBigInteger`, admite nulos, FK a `oferta.id`): una **oferta complementaria** apunta a la original. Sirve para los cambios de alcance durante la ejecución, que generan un encargo nuevo.

### 1.5 Plantilla de servicios por curso (`curso_servicio`)
Hoy nada dice qué servicios lleva cada curso. La tabla nueva `curso_servicio` es la **plantilla** del curso. Se rellena una vez, en el catálogo:
- Python: Docencia, Aula informática, Equipo informático, Manual, Coffee break.
- Impresión 3D: Docencia, Aula taller, Impresora 3D, Filamento...

Al elegir el curso en una oferta, cada fila se copia a una línea, con la cantidad calculada según la unidad del servicio. Así el comercial no tiene que acordarse de ninguna línea, y un curso con otras necesidades se configura con datos, sin programar.

| Columna | Para qué |
|---|---|
| `curso_catalogo_id`, `servicio_id` | Este curso lleva este servicio (índice único: una vez por curso) |
| `obligatorio` | `boolean`, por defecto `true`: el comercial no puede quitar la línea |
| `cantidad_defecto` | `decimal(10,2)`, admite nulos: solo para la unidad `ud` (por ejemplo, 5 impresoras). Las demás unidades se calculan |
| `por_consumo` | `boolean`, por defecto `false`: se copia a `linea_oferta.por_consumo` |
| `orden` | Orden de las líneas en la oferta |

Más el modelo `CursoServicio` y la relación `curso_servicios()` en `CursoCatalogo`. El código, paso a paso, está en `2026-12-03_jorge_plantilla_minima.md`.

## Etapa 2: cuando se acuerde el contrato fiscal (reunión con Javier y Rodrigo)

### 2.1 Tu catálogo de IVA alineado con el de Javier
El diseño de Javier distingue el **tratamiento** (`sujeto`, `exento`, `no_sujeto`), el **porcentaje** y el **motivo** de la exención (por ejemplo, "Exenta, art. 20.Uno.9.º Ley 37/1992"). Hoy `tipo_iva` solo tiene `codigo` y `porcentaje_iva` (entero). Cuando se acuerde, una migración que añada lo que falte. Más adelante, cada `servicio` tendrá también un IVA por defecto (`iva_defecto`): mira "Para más adelante".

### 2.2 Pantalla de oferta (la usa el comercial)
Hazla con los componentes del ERP: `x-erp.formulario`, `x-erp.tabla`, `x-erp.modal`, `x-erp.selector-relacion`, `x-erp.estado` y `x-erp.aviso`. Mira `resources/views/comercial/propuestas/create.blade.php` de Javier como **referencia** (el paso de revisión, por ejemplo), pero no la copies entera.

Secciones:
- **Cliente y datos generales:** cliente (`empresas`), descripción, anticipo.
- **Edición:** curso del catálogo, fechas, lugar y plazas. Ojo: falta decidir cuándo nace la edición (pregunta abierta). En cualquier caso, la plantilla necesita alumnos, días y horas para calcular las cantidades, así que esos datos se piden antes que las líneas.
- **Líneas:** al elegir el curso, salen solas de su plantilla (punto 1.5). Cada línea lleva:
  - servicio (la unidad sale del servicio);
  - detalle;
  - cantidad, calculada según la unidad:

    | Unidad | Cantidad |
    |---|---|
    | `hora` | horas |
    | `dia` | días |
    | `alumno` | alumnos |
    | `alumno_dia` | alumnos × días |
    | `alumno_hora` | alumnos × horas |
    | `grupo` | 1 |
    | `ud` | `cantidad_defecto`, o la escribe el comercial |
  - precio;
  - tratamiento fiscal;
  - "por consumo", copiado de la plantilla.

  **Lo que hace el comercial:**
  - revisa las líneas y pone los precios;
  - puede cambiar cantidades, quitar líneas opcionales y añadir servicios que no estén en la plantilla.

  **Lo que hace la pantalla:**
  - si cambian alumnos, días u horas, recalcula las cantidades que el comercial no haya tocado a mano;
  - no deja quitar una línea obligatoria;
  - avisa si se ha quitado una opcional;
  - no deja enviar una línea sin precio o con cantidad 0.
- **Resumen:** base, cuota por tipo y total. Para calcularlo, usa `App\Support\Dinero` y `App\Services\Facturacion\CalculadoraFactura::calcular()`, el mismo cálculo que el ERP. **Nunca `float`.**

Recuerda que el ERP tiene un test que prohíbe consultas SQL en las vistas Blade: los datos se preparan en el controlador o en un servicio.

## Etapa 3: cuando Javier haya implementado su diseño (P6)

### 3.1 Adaptador de envío
Por ejemplo, `App\Services\Formacion\EnviarOfertaService::enviar(int $ofertaId): int`. Dentro de una transacción:
1. lee la oferta y sus líneas vigentes;
2. monta el array (tabla de abajo) y llama a `GuardarPropuestaService::crear()`;
3. guarda el id en `oferta.propuestas_id` y pasa la oferta a ENVIADO.

| Clave | Valor | Observaciones |
|---|---|---|
| `titulo` | `oferta.descripcion` | Máximo 255 |
| `es_formacion` | `true` | |
| `destinatarios` | `[['empresa_id' => oferta.cliente_id]]` | |
| `conceptos[]` | **Uno por cada línea vigente**, sin partidas | |
| `…concepto` | "Edición · servicio", por ejemplo "PRL básico (1-3 dic) · Docencia" | Para distinguir ediciones |
| `…descripcion` | `linea_oferta.detalle` y, si es por consumo, el texto "se facturará según cantidad real a X €/unidad" | El cliente debe leerlo |
| `…cantidad`, `…precio_unitario` | Como **texto** con 2 decimales: `"20.00"`, `"50.00"` | Nunca `float` |
| `…unidad` | `unidad_servicio.codigo` | Campo nuevo de Javier |
| Datos fiscales | Tratamiento, porcentaje y motivo de la línea | Según el contrato acordado |
| `…ref_origen` | `"linea_oferta:{id}"` | Campo nuevo de Javier |
| `…por_consumo` | `linea_oferta.por_consumo` | Campo nuevo de Javier |

**Versión 2 de una oferta:**
- si la propuesta del ERP está en `borrador`, se llama a `actualizar()` con la `revision` actual (la da `datos($id)`);
- si ya se presentó, se llama a `crear()` y se cancela la anterior con el servicio de cancelación de Javier (P5);
- si ya se aceptó, no se permite: el cambio será una oferta complementaria o una liquidación.

**El test más importante:** que el array que montas lo acepte el servicio de Javier y salgan base 1.480,00, cuota 60,60 y total 1.540,60 con el ejemplo de PRL. Si Javier cambia su formato, este test te avisa.

### 3.2 Estados de vuelta
Formación lee la propuesta y sus encargos y actualiza la oferta: encargo aceptado → ACEPTADO; rechazado → RECHAZADO; propuesta cancelada por una versión nueva → SUSTITUIDO. Para empezar basta con hacerlo al abrir la oferta o con un botón "actualizar estado".

### 3.3 Enlaces al ERP
Desde la oferta y la edición, enlaces a la propuesta, al encargo y al proyecto del ERP. Así el coordinador salta directamente a gestionar los recursos.

## Etapa 4: liquidación (cuando Rodrigo tenga su servicio de registro)

Al acabar la edición, una pantalla para confirmar las cantidades reales de las líneas "por consumo". Formación las propone a partir de los datos reales y el coordinador las confirma o las corrige:

| Unidad | Propuesta de cantidad real |
|---|---|
| `alumno` | Alumnos matriculados (o asistentes: pregunta abierta) |
| `alumno_dia` | Alumnos × días de la edición |
| `alumno_hora` | Alumnos × horas de la edición |
| `hora`, `dia`, `grupo`, `ud` | La cantidad aceptada, editable |

Después, con `ref_origen`, formación encuentra el concepto de la versión aceptada que corresponde a cada línea y llama al servicio de liquidación de Rodrigo.

**Test:** con 18 alumnos, manuales 18 y coffee breaks 54. La factura sale con base 1.540,00, cuota 65,16 y total 1.605,16.

## Oferta complementaria (cuando haga falta)

Una oferta nueva con `oferta_origen_id` apuntando a la original sigue el mismo circuito y genera **su propio encargo**. No necesita nada de nadie.

## Para más adelante

- **Dos columnas nuevas en `servicio`**, en una migración nueva:
  - **`precio_referencia`:** precio de **venta** de referencia, nunca un coste. Es `decimal`, nunca `float`.
  - **`iva_defecto`:** el tipo de IVA por defecto, una referencia a `tipo_iva`. Se hará cuando esté acordado el contrato fiscal (2.1).

  Al generar las líneas desde la plantilla, los dos valores se copian a la línea, y el comercial los puede cambiar. El precio y el IVA siguen siendo de cada línea.
- Pantalla de catálogo para mantener cursos, servicios y plantillas. Hasta entonces, se rellenan con SQL (paso 3.7 de `2026-12-03_jorge_primeros_pasos.md`).
- Alumnos y RGPD: el NIF y la dirección van en claro, y el ERP cifra los de `personas`.
- Asistencias y diplomas.
- Convocatorias abiertas.
- Anticipo (`oferta.anticipo_pago`) con la tarea 5 de Rodrigo.

¡Ánimo!
