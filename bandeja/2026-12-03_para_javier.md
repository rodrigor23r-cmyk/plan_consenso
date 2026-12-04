# Para Javier: formación en el ERP (2026-12-03)

Hola, Javier:

Gracias por fusionar la #155 de Jorge y por el diseño de IVA por partida (#173). **Tu diseño encaja con lo que necesita formación** y lo tomamos como base. La solución completa y sus razones están en `2026-12-03_formacion_erp_solucion.md`. Aquí va solo lo que te afecta a ti.

## Cómo usará formación tu parte

- **Una oferta de formación se convierte en una propuesta tuya.** Formación llamará a `GuardarPropuestaService::crear()` (y a `actualizar()` mientras sea borrador) con `es_formacion => true`.
- **Un concepto sin partidas por cada servicio** (Docencia, Aula, Manuales, Coffee break). Según tu diseño, un concepto sin partidas es una línea económica: cada uno llevará su cantidad, unidad, precio y tratamiento fiscal. Formación no deduce el tratamiento: lo elige el comercial línea a línea, como pide tu diseño.
- **Presentar, aceptar, el encargo y el proyecto siguen tu circuito de siempre.** Que el ERP cree un trabajo por concepto nos viene perfecto: el coordinador recibe un trabajo por servicio y lo ejecuta con tus herramientas (espacios, almacén, compras, contrataciones externas).
- **Cambios durante la ejecución.** Una ampliación de alcance será una propuesta nueva con su propio encargo (sin cambios en encargos). Un cambio de cantidad en líneas pactadas "por consumo" lo resuelve facturación con una liquidación. **Ninguna versión aceptada se modifica**, como dice tu punto 5.

## Lo que te pedimos

Las peticiones P1 a P4 son casi todo borrar código. La P6 encaja dentro de tu diseño.

### P1. Quitar la parte visual de formación del formulario de propuestas
La UI de #133 nos ha servido de referencia mientras Jorge terminaba el modelo. Ahora que el módulo existe, para que haya una sola puerta:
- `resources/views/comercial/propuestas/create.blade.php`: la casilla `es-formacion` y la sección `datos-formacion` (líneas 86-148), y su JavaScript (desde la línea 871).
- `app/Http/Requests/Comercial/PropuestaRequest.php`: las reglas `es_formacion` y `formacion.*` (líneas 55-61). Así el formulario del ERP nunca puede marcar una propuesta como formación.
- `GuardarPropuestaService`: `$snapshot['formacion']` (línea 245).

### P2. Que la marca `es_formacion` no se pierda al editar
En `GuardarPropuestaService`, línea 163:
```php
$cabecera['es_formacion'] = (bool) ($datos['es_formacion'] ?? ($actual->es_formacion ?? false));
```
**La columna se queda.** Solo la pone a `true` formación, al crear.

### P3. Quitar la plantilla "Formación corporativa"
De `public/js/comercial-propuestas.js` (línea 85). La opción "Formación" del tipo de partida puede quedarse.

### P4. No dejar editar desde el ERP una propuesta con `es_formacion = 1`
- En `PropuestaController::edit()` y `update()`, rechazar con un mensaje del tipo "Esta propuesta se gestiona desde Formación".
- En `show()`, mostrarla como no editable.
- **Presentar, aceptar y rechazar sí deben seguir funcionando.**
- **Importante:** no lo metas en `PoliticaEdicionPropuesta::permiteEditar()`. `actualizar()` también la usa, y formación lo necesita mientras la propuesta sea borrador.

### P5. Una operación para cancelar una propuesta
El estado `cancelada` existe, pero nada lo pone. La necesitamos para la versión 2 de una oferta ya presentada: formación crea una propuesta nueva y cancela la anterior. Por ejemplo, `CancelarPropuestaService::cancelar(int $propuestaId, string $motivo): void`, que:
- pone la propuesta en `cancelada` y cancela sus encargos pendientes;
- **se niega** si hay algún encargo aceptado o alguna factura;
- deja constancia en el historial (versiones o auditoría, como prefieras).

### P6. Tres cosas dentro de tu diseño de IVA por línea económica
1. **`unidad` en el concepto sin partidas.** Tu contrato ya dice que cada línea económica tiene unidad; hoy `conceptos_propuesta` no tiene esa columna. Formación mandará `hora`, `dia`, `alumno`, `alumno_dia`, `alumno_hora`, `grupo` o `ud`.
2. **`ref_origen` en el concepto** (`VARCHAR(100)`, admite nulos; las partidas ya lo tienen). Formación mandará `linea_oferta:55`. Como al guardar se crean conceptos nuevos con ids nuevos, es la única forma segura de saber después qué concepto (y qué línea de factura) sale de cada línea de la oferta. Debe conservarse en cada guardado y quedar en la versión. No hace falta que el formulario lo muestre ni lo edite.
3. **`por_consumo` en la línea económica** (booleano, por defecto `false`): "se factura según consumo real". Tiene que quedar en la versión aceptada y verse en la ficha y en el PDF de la propuesta y del encargo, porque es parte de lo que acepta el cliente. Los importes de la versión siguen siendo los estimados. Si te sirve para tus servicios (por ejemplo, consultoría por horas reales), puedes ofrecerlo también en tu formulario.

**Sobre el cálculo:** como dices, sin dos algoritmos. `App\Services\Facturacion\CalculadoraFactura::calcular()` (de Rodrigo) ya agrupa por tipo y redondea la cuota de cada grupo. Te proponemos reutilizarla directamente: así la propuesta y la factura cuadran por construcción.

**Sobre la puerta de tu fase 4:** de acuerdo en no habilitar propuestas con varios tipos de IVA hasta que facturación sepa facturarlas. Rodrigo trabajará en paralelo contra el formato v2 que acordemos.

## Propuesta de reunión (tu fase 1: "acordar contrato")

Los tres (tú, Jorge y Rodrigo) para cerrar:
- los tratamientos y los motivos de exención;
- el formato del snapshot v2 (`version_fiscal`, `desglose_fiscal`);
- los campos `unidad`, `ref_origen` y `por_consumo`;
- qué valor tiene `tipo_iva` en una propuesta mixta.

Jorge adaptará su catálogo de tipos de IVA a lo que se acuerde.

## Esbozo técnico (orientativo; los detalles son tuyos)

| Petición | Ficheros | Pruebas sugeridas |
|---|---|---|
| P1-P3 | `create.blade.php`, `PropuestaRequest.php`, `GuardarPropuestaService.php`, `comercial-propuestas.js` | El formulario ya no muestra la sección; un POST con `es_formacion = 1` desde el formulario no marca la propuesta |
| P2 | `GuardarPropuestaService.php` | `actualizar()` sobre una propuesta de formación conserva `es_formacion = 1` |
| P4 | `PropuestaController.php` (`edit`, `update`, `show`) | 403 o redirección al editar una de formación; presentar y decidir siguen funcionando; `actualizar()` por servicio sigue funcionando en borrador |
| P5 | `app/Services/Comercial/CancelarPropuestaService.php` (nuevo); si quieres, ruta y botón | Cancela una presentada sin aceptar; se niega con un encargo aceptado o una factura; cancela los encargos pendientes |
| P6 | Migración aditiva en `conceptos_propuesta` (`unidad`, `ref_origen`, `por_consumo` y los campos fiscales de tu diseño) y `por_consumo` en las partidas; `GuardarPropuestaService` (guardar, edición parcial, versión); ficha y PDF | `crear()` con 4 conceptos sin partidas y 4 tratamientos: bases, cuotas y total iguales a los de `CalculadoraFactura`; `ref_origen` y `por_consumo` sobreviven a `actualizar()` y quedan en la versión |

**Caso de prueba común** (lo usaremos los tres): curso de PRL con Docencia 20 h × 50,00 (exento), Aula 20 h × 9,00 (21 %), Manuales 15 × 8,00 (4 %, por consumo) y Coffee break 45 × 4,00 (10 %, por consumo). Base 1.480,00, cuota 60,60, total 1.540,60.

Si algo de esto choca con lo que tienes en marcha, dínoslo y lo ajustamos. Gracias.
