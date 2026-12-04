# Para Rodrigo: facturación y coordinación (2026-12-03)

Tu parte de la solución de `2026-12-03_formacion_erp_solucion.md`. Hay dos papeles: **responsable de facturación** (código) y **coordinador del acuerdo** (personas).

Con estas decisiones, de tu nota `rod_plan/22_formacion_unidades_impacto.md` aplica el **nivel B** completo (unidad e IVA por línea) y **una parte del nivel C**: la facturación por consumo real, pero siempre a la empresa, no a alumnos particulares.

## Coordinación (antes del código)

1. **Enviar los documentos:** `2026-12-03_para_javier.md` a Javier y `2026-12-03_para_jorge.md` a Jorge, más el general a los tres y a Alberto. El mensaje de la fase 2 del 2-dic no se envía: queda sustituido.
2. **Convocar la reunión del contrato fiscal** (la fase 1 del diseño #173 de Javier). Puntos:
   - tratamientos (`sujeto`, `exento`, `no_sujeto`) y motivos;
   - formato del snapshot v2 (`version_fiscal`, `desglose_fiscal`);
   - `unidad`, `ref_origen` y `por_consumo` en las líneas económicas;
   - qué vale `tipo_iva` en una propuesta mixta;
   - si Javier y Jorge reutilizan `CalculadoraFactura`.
3. **Asesoría:** confirmar el tratamiento de cada servicio de formación (exención del art. 20.Uno.9.º y servicios accesorios) y la mención obligatoria de la exención en la factura.
4. **Preguntas al cliente:** qué es un alumno real (matriculado o asistente) y cómo se combina el anticipo con la liquidación.

## Acciones técnicas de facturación

### F1. Borrador de factura para la versión v2 (camino crítico)
El diseño de Javier no habilita las propuestas con varios tipos de IVA hasta que tu borrador sepa facturarlas, así que esto va primero. Puedes empezar en cuanto se acuerde el formato, con versiones v2 de prueba escritas a mano.

En `CrearBorradorFactura`:
- **Versión v1** (la actual, con `tipo_iva` único): se queda igual. No se reescriben históricos.
- **Versión v2:** el tratamiento se lee **de cada línea económica**. Un concepto sin partidas da una línea de factura con su propio IVA, que es el caso de formación. Para conceptos con partidas de tipos distintos, decide tú (en la reunión): partidas como líneas, o agrupadas por concepto y tratamiento.
- **Regla 5** (el cuadre): se compara contra el **desglose** de la versión, tipo a tipo, y no solo contra los totales.
- Si llega una versión que no entiendes, se rechaza con un mensaje claro y no se inventa nada.

### F2. Unidad y motivo en la línea de factura
- Migración aditiva en `lineas_factura`: `unidad` (`VARCHAR(30)`, admite nulos), y `tratamiento` y `motivo` según lo que se acuerde.
- `EmitirFactura`: los copia al congelar la factura. La inmutabilidad de la 2c ya protege la emitida.
- Ficha (3a) y PDF (3c): columna de unidad, desglose por tipo y mención de la exención.

### F3. Liquidación por consumo (cuando F1 funcione)
- **Tabla nueva**, por ejemplo `liquidaciones_encargo`: `encargo_id`, `concepto_propuesta_id`, `cantidad` `DECIMAL(10,2)`, `registrado_por`, fechas, y `UNIQUE(encargo_id, concepto_propuesta_id)`.
- **Servicio público** para formación (y para otros servicios en el futuro). Por ejemplo, `RegistrarLiquidacionService::registrar(int $encargoId, array $cantidades): void`, que comprueba:
  - que el encargo está aceptado;
  - que cada concepto es de la versión aceptada y está marcado `por_consumo`;
  - que las cantidades son ≥ 0 y tienen como mucho 2 decimales;
  - que no hay ninguna factura emitida (si hay un borrador, se vuelve a generar).
- **En el borrador:** los conceptos por consumo usan la cantidad liquidada con el precio y el tratamiento aceptados. Si a un concepto por consumo le falta su liquidación, el borrador **se para**.
- **Regla 5 con liquidación:** los mismos precios y tratamientos que la versión aceptada. Solo cambian las cantidades de las líneas por consumo, y el cálculo se rehace con `CalculadoraFactura`. La ficha muestra la diferencia: "18 alumnos (aceptado: 15)".
- `encargos.importe_acordado` se queda como importe estimado. La factura puede ser distinta.

### F4. `CalculadoraFactura` como cálculo común
Si Javier y Jorge la reutilizan, pasa a ser una pieza compartida. Hay que mantener estable su interfaz (`calcular(array $lineas): array`) y anotarlo en su docblock.

## Pruebas comunes (el ejemplo de PRL)

| Caso | Resultado |
|---|---|
| Versión aceptada: Docencia 1.000,00 exento, Aula 180,00 al 21 %, Manuales 120,00 al 4 % (por consumo), Coffee 180,00 al 10 % (por consumo) | Base 1.480,00, cuota 60,60, total 1.540,60, con 4 líneas y su IVA |
| Liquidación: 18 manuales y 54 coffee breaks | Base 1.540,00, cuota 65,16, total 1.605,16 |
| Concepto por consumo sin liquidar | El borrador se para |
| Versión v1 antigua | Igual que hoy |

## Más adelante
- **Tarea 5 (anticipos):** el dato ya existe en `oferta.anticipo_pago`. Con liquidación, la factura final sería la liquidación menos lo anticipado (pendiente del cliente).
- **Tarea 6 (rectificativas):** cuando la liquidación cambie después de emitir.
- **Ampliación sobre el mismo encargo,** si las ofertas complementarias pasan a ser frecuentes.
