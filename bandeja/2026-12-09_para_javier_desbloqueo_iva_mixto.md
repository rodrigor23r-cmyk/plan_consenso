# Para Javier: habilitar las propuestas con IVA mixto (fase 4 de tu diseño)

> De Rodrigo, 2026-12-09. Los números de línea son los de `main` en `5651513`.

Hola, Javier:

En tu diseño (`docs/DISENO_IVA_POR_PARTIDA.md`, §3, fase 4) dejaste el flujo mixto bloqueado hasta que facturación supiera facturarlo y hubiéramos hecho la prueba conjunta. **La parte de facturación ya está en `main`** (PR #196, F1). Te dejo lo que hace y lo que creo que falta en tu lado para abrirlo. Son ficheros tuyos: decides tú cómo hacerlo.

## 1. Qué hace ya facturación con una versión mixta (#196)

- Lee el formato de #175 tal como lo confirmamos:
  - en cada concepto y partida, `iva_efectivo`, `iva_porcentaje` e `iva_motivo_efectivo`;
  - en la versión, `desglose_iva`;
  - `tipo_iva = null` significa «IVA por línea».
- El borrador sale con **una línea por concepto, tratamiento y motivo**. Si todas las partidas de un concepto comparten tratamiento, sale una sola línea, como antes.
- Comprueba que el total **y el desglose, grupo a grupo** (base y cuota por código), coinciden con los de la versión aceptada. Si no, no crea el borrador.
- No emite una línea `exento`, `tipo_cero` o `no_sujeto` sin motivo.
- Las versiones antiguas, con un solo `tipo_iva`, siguen igual.
- Ya está probado con tu `GuardarPropuestaService`: `BorradorIvaPorLineaTest`, con tu propuesta mixta y con el ejemplo de PRL. Como hoy no se puede aceptar una mixta, en esas pruebas el encargo aceptado se inserta a mano.

## 2. Lo que falta en comercial (por orden de importancia)

Hoy **ningún test comprueba el bloqueo**. Si solo se quitan los `throw`, la CI pasaría en verde aunque quedaran pantallas a medias. Por eso te dejo la lista completa de lo que he encontrado.

### 2.1 Los dos bloqueos

| Dónde | Qué hace hoy |
|---|---|
| `app/Services/Comercial/AceptarPropuestaService.php`, `decidir()`, líneas 80–82 | `throw` «La versión requiere integrar el desglose fiscal con Facturación.» si la versión tiene `desglose_iva` y `tipo_iva` es `null` |
| `app/Services/Comercial/FiscalidadPropuesta.php`, `comprobarEncargo()`, líneas 98–103 | `throw` «Este borrador requiere adaptar Facturación…» |

`comprobarEncargo()` se llama desde **tres** sitios. Al quitarlo se abren los tres:
- `AceptarPropuestaService::aceptar()`, línea 33;
- `CrearEncargoGenericoService`, línea 101;
- `VinculosComercialesService`, línea 67.

Conviene revisar que ninguno de los tres suponga después que `tipo_iva` es un número. Yo no he visto que lo hagan: `aceptar()` toma `importe_acordado` de `$version->total`, que en una mixta es correcto.

### 2.2 Pantallas y PDF que siguen tratando la mixta como «pendiente de Facturación»

1. **Ficha de la propuesta** (`resources/views/comercial/propuestas/show.blade.php`):
   - `$integracionFiscalPendiente` (línea 6) muestra el aviso «la generación de encargos está bloqueada hasta integrar Facturación» (línea 21);
   - además oculta dos acciones: la de preparar el encargo de cada destinatario (condición de la línea 103) y «crear encargo» (línea 232).

   Si solo se quitan los `throw`, el servicio deja pasar pero la pantalla sigue diciendo que no.
2. **PDF del presupuesto** (`DocumentosPdfController::presupuesto()`, líneas 33–46, y `documentos/pdf/comercial.blade.php`, línea 5). Con `$fiscalPendiente`, el PDF sale marcado como **«BORRADOR INTERNO · No válido para contratación. Pendiente de integración fiscal con Facturación»**. Es lo que recibe el cliente para aceptar, así que esa marca tiene que desaparecer.
3. **PDF del encargo** (`DocumentosPdfController::encargo()`, líneas 59–71). Considera la parte fiscal «definida» solo si `tipo_iva` no es nulo. En un encargo mixto aceptado saldría **sin IVA ni total** y con el aviso «Tratamiento fiscal pendiente de confirmar».

   Una idea, por si te sirve: pasarle `gruposIva` desde `desglose_iva` de la versión y considerar la parte fiscal definida si hay desglose, igual que ya hace el del presupuesto.
4. **Ficha del encargo** (`EncargoController::show`, líneas 182–183, y `comercial/encargos/show.blade.php`, líneas 20 y 121). Funciona, pero muestra «IVA» sin porcentaje y sin desglose por tipos. Es menor; quizá quieras mostrar los grupos.

## 3. La prueba conjunta

Es la que pide tu fase 4: «propuesta → aceptación → borrador, también con versiones antiguas». Te propongo un test de punta a punta, con dos casos.

**Caso PRL:**

| Concepto | Importe | IVA |
|---|---|---|
| Docencia 20 h × 50,00 | 1.000,00 | `exento`, con motivo |
| Aula 20 h × 9,00 | 180,00 | `general` 21 % |
| Manuales 15 × 8,00 | 120,00 | `superreducido` 4 % |
| Coffee break 45 × 4,00 | 180,00 | `reducido` 10 % |
| **Total** | **1.480,00 + 60,60 = 1.540,60** | |

Pasos:
1. `GuardarPropuestaService::crear()` con esos conceptos.
2. `AceptarPropuestaService::aceptar()` y `decidir($encargo, 'aceptado', null)`.
3. `App\Services\Facturacion\CrearBorradorFactura::desdeEncargo($encargo)`. Debe salir un borrador con 4 líneas, una por concepto, y base 1.480,00, IVA 60,60 y total 1.540,60.
4. `App\Services\Facturacion\EmitirFactura::emitir($factura)`. Debe salir un número `FAC-AAAA-NNNN` y los mismos totales.

**Caso de una versión antigua** (un solo `tipo_iva`, sin `desglose_iva`): el mismo circuito tiene que seguir funcionando como hoy.

**A mano, en el navegador:**
- crear una propuesta mixta;
- comprobar que el PDF del presupuesto ya no dice «borrador interno»;
- aceptar, abrir el encargo y su PDF;
- en Facturación → Encargos por facturar, crear el borrador y emitirlo;
- en la ficha de la factura deben verse el tratamiento y el motivo de cada línea y el desglose por tipo.

Puedes poner el test en tu PR. Si lo prefieres, lo añado yo en un PR de facturación en cuanto fusiones el tuyo. Dime qué te va mejor.

## 4. Lo que NO hace falta para esto

- **No depende de la P6** (`unidad`, `ref_origen` y `por_consumo`). La P6 sigue pendiente aparte: la necesito para la siguiente tarea de facturación (F2), no para habilitar las mixtas.
- No hay que tocar nada de facturación ni de formación.

Gracias. Cualquier cosa que no cuadre con tu diseño, dímelo y lo vemos.
