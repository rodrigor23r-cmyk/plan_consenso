# Jorge: plan para construir el módulo de formación (11-dic-2026)

> **Para:** Jorge (dueño del módulo de formación). **De:** Rodrigo.
> **Estado de partida:** `main` `29463d4`, 11-dic-2026, con tu PR #237 ya fusionado.
> **Plazo del proyecto:** 15 de enero de 2027.

Este plan dice **qué construir y en qué orden**. **Las decisiones las tomas tú.** En cada paso hay una lista de preguntas para que tu agente de IA te las haga antes de escribir código. La recomendación que acompaña a cada pregunta es solo una sugerencia.

---

## 0. Cómo usar este plan

- **Un paso = una issue, una rama y un PR.** Sigue el orden: cada paso usa lo que deja hecho el anterior.
- **Cada paso tiene siempre las mismas partes:**
  - **Para qué:** qué problema resuelve.
  - **Depende de:** qué tiene que estar fusionado antes.
  - **Decisiones:** las preguntas que te hace tu agente, cada una con su recomendación.
  - **Reglas ya fijadas:** acordadas con el equipo. No se vuelven a discutir.
  - **Tests mínimos:** cada regla tiene su test.
  - **Terminado cuando:** las casillas que deben quedar marcadas para abrir el PR.
- **⚠️ marca las decisiones que afectan a otros** (Javier en comercial, Rodrigo en facturación). Antes de cerrarlas, coméntalas con ellos.
- **El paso 1 explica cómo pedirle el trabajo a tu agente**, de principio a fin (sección 1.7). En los demás pasos se repite el mismo guion: solo cambia el número de paso.
- **Tamaño:** S = uno o dos días, M = de tres a cuatro días, L = una semana o más.

### Camino mínimo, si el tiempo aprieta

| Prioridad | Pasos | Resultado |
|---|---|---|
| **1. Imprescindible** | 1 → 2 → 3 → 4 → 5a → 6 → 7 | Un curso se oferta, llega al ERP como propuesta, el cliente la acepta y sale el encargo, el proyecto y la factura |
| **2. Muy conveniente** | 5b, 8, 9 | Líneas automáticas desde la plantilla, alumnos y matrículas, y liquidación por alumnos reales |
| **3. Si sobra tiempo** | 10 | Oferta complementaria, itinerarios, asistencias, convocatorias abiertas, anticipos |

---

## 1. Dónde estamos (comprobado en GitHub el 11-dic)

### Lo que ya está hecho por ti

| Issue | PR | Contenido |
|---|---|---|
| #131 | #155, #192 | Modelo de formación: tablas, modelos y catálogos fijos en una migración (estados, familias, niveles, `tipo_iva` alineado con el ERP, unidades). En `linea_oferta`: `por_consumo` e `iva_motivo`. Tabla `curso_servicio` (la plantilla de cada curso). Dinero con `decimal:2` |
| #205 | #206, #237 | **Catálogo de cursos completo:** listado con búsqueda, filtros y 20/50/100 por página; alta; edición; activar y desactivar; borrado seguro, solo si el curso no se usa; `codigo` y `activo`. Seeder de pruebas con 100 cursos y 100 ediciones. CI en verde |

### Lo que han hecho otros y puedes usar ya (sin cambiar su código)

| De | Qué | Dónde |
|---|---|---|
| Javier | Solo formación marca una propuesta como `es_formacion`, y comercial no puede editar las propuestas de formación, aunque sí presentarlas, aceptarlas y rechazarlas | `PropuestasOrigenFormacionTest` |
| Javier | Crear, actualizar y leer propuestas. Cada concepto admite `unidad`, `iva_codigo`, `iva_motivo`, `ref_origen` (máximo 100) y `por_consumo` | `App\Services\Comercial\GuardarPropuestaService`: `crear()`, `actualizar()`, `datos()` |
| Javier | Cancelar una propuesta. Se niega si ya hay un encargo aceptado | `CancelarPropuestaService::cancelar($id, $motivo)` |
| Javier | Al aceptar, se crea el encargo. Al decidir «aceptado», se crea el **proyecto con un trabajo por concepto**: Docencia, Aula, Manuales… | `AceptarPropuestaService::aceptar()` y `decidir()` |
| Rodrigo | La factura sale con una línea por concepto, cada una con su IVA y su unidad | Facturación (F1, F2) |
| Rodrigo | **Liquidación por consumo:** formación lee las líneas «por consumo» de un encargo y registra las cantidades reales | `ConsultaConsumoEncargo::lineas($encargoId)` y `RegistrarConsumo::registrar($encargoId, [clave => cantidad])` |
| Rodrigo | Dinero en céntimos y el mismo cálculo de base, cuota y total que la factura | `App\Support\Dinero` y `App\Services\Facturacion\CalculadoraFactura::calcular()` |

### Lo que falta

- **Servicios:** la tabla `servicio` existe, pero en una instalación nueva está **vacía** y no tiene pantalla. Sin servicios no hay plantilla ni oferta.
- **Plantilla de cada curso** (`curso_servicio`): sin pantalla.
- **Ediciones:** sin pantalla. Hoy solo las crea el seeder.
- **Ofertas, envío al ERP, estados de vuelta, alumnos, matrículas y liquidación:** sin empezar.

### Diferencias con lo acordado el 3-dic (se deciden en el paso 4)

- Siguen existiendo `material` y `contrato_docencia`. Se acordó retirarlas porque los recursos se gestionan en el ERP. Además, el #192 dejó `contrato_docencia.persona_id` admitiendo nulos.
- No existe `oferta.oferta_origen_id`, necesaria para las ofertas complementarias.
- `servicio` no tiene `precio_referencia` ni un IVA por defecto. Se dejaron «para más adelante».

---

## 2. El recorrido completo (el mapa)

| # | Qué pasa | Quién | Dónde | Paso del plan |
|---|---|---|---|---|
| 1 | Hay cursos en el catálogo | Administrador | Formación | ✅ hecho |
| 2 | Hay servicios: Docencia, Aula estándar, Aula informática, Manual, Coffee break… | Administrador | Formación | **1** |
| 3 | Cada curso dice qué servicios lleva (su plantilla) | Administrador | Formación | **2** |
| 4 | Se programa una edición: fechas, lugar, plazas, días y horas | Comercial o coordinador | Formación | **3** |
| 5 | El comercial prepara la oferta. Las líneas salen de la plantilla y él pone los precios y el IVA | Comercial | Formación | **4, 5** |
| 6 | Al enviarla, formación crea la propuesta en el ERP, con un concepto por línea | Comercial | Formación → ERP | **6** |
| 7 | Se presenta al cliente y se registra su decisión. Si la acepta, el ERP crea el encargo y el proyecto | Comercial | ERP (Javier) | ya funciona |
| 8 | Formación lee el resultado: ACEPTADO, RECHAZADO o SUSTITUIDO, con enlaces al ERP | Automático | Formación | **7** |
| 9 | Se matricula a los alumnos | Coordinador | Formación | **8** |
| 10 | El coordinador gestiona los recursos: aulas, almacén, compras, contrataciones externas | Coordinador | ERP | ya funciona |
| 11 | Se registran las cantidades reales de las líneas «por consumo» | Coordinador | Formación → facturación | **9** |
| 12 | Se crea el borrador de factura, se emite y se cobra | Administración | Facturación (Rodrigo) | ya funciona |

**Ejemplo que sirve de prueba en todo el plan (PRL, 15 alumnos, 3 días):**

| Línea | Unidad | Cantidad | Precio | IVA | Base | Cuota | ¿Por consumo? |
|---|---|---|---|---|---|---|---|
| Docencia | hora | 20 | 50,00 | exento (con motivo) | 1.000,00 | 0,00 | No |
| Aula | hora | 20 | 9,00 | general 21 % | 180,00 | 37,80 | No |
| Manuales | alumno | 15 | 8,00 | superreducido 4 % | 120,00 | 4,80 | **Sí** |
| Coffee break | alumno_dia | 45 | 4,00 | reducido 10 % | 180,00 | 18,00 | **Sí** |
| **Total** | | | | | **1.480,00** | **60,60** | **1.540,60** |

Con 18 alumnos reales, la factura queda en base **1.540,00**, cuota **65,16** y total **1.605,16**. Los tipos de IVA son solo un ejemplo: los reales los fija la asesoría.

---

## 3. Los pasos

### Paso 1. Catálogo de servicios [S]

**Para qué.** Sin servicios no se puede construir la plantilla de un curso ni una oferta. Es un paso pequeño y muy parecido al catálogo de cursos que ya hiciste, así que sirve para practicar el guion de la sección 1.7 con algo conocido.

**Depende de:** nada.

#### 1.1 Decisiones (te las pregunta tu agente)

| # | Pregunta | Recomendación |
|---|---|---|
| D1.1 | ¿Se puede borrar un servicio? | Solo si no se usa en ninguna plantilla (`curso_servicio`) ni en ninguna línea de oferta (`linea_oferta`). Si se usa, se desactiva. Es lo mismo que hiciste con los cursos, así que hace falta la columna `activo` |
| D1.2 | ¿El nombre del servicio es único? | Sí. «Aula» repetido dos veces confundiría al comercial: «Aula estándar» y «Aula informática» son servicios distintos |
| D1.3 | ¿Qué significa `propio`? ¿Sirve para algo, aparte de informar? | Para empezar, solo informa: «lo prestamos con medios propios» o «lo subcontratamos». Pregúntate si hace falta una etiqueta más clara en la pantalla |
| D1.4 | ¿Se añaden ya el **precio de referencia** y el **IVA por defecto** del servicio? | Sí, ya, y los dos admitiendo nulos: `precio_referencia` como `decimal(10,2)` y `tipo_iva_id` como clave foránea a `tipo_iva`. La oferta del paso 5 los copia a cada línea, y el comercial los puede cambiar. Es un precio de **venta**, nunca un coste |
| D1.5 | ¿Se puede cambiar la unidad de un servicio que ya se usa? | No: cambiaría cómo se calculan las cantidades. Es la misma idea que «un curso con ediciones no cambia sus horas» |
| D1.6 | ¿Quién gestiona los servicios? | Igual que en los cursos: el administrador los crea y los edita, y el comercial con permiso para ver propuestas solo los ve |
| D1.7 | ¿Los servicios básicos (Docencia, Aula estándar, Aula informática, Equipo informático, Manual, Coffee break) van en una migración o en el seeder de pruebas? | En el seeder de pruebas. No son datos fijos que necesite el código: cada consultora tendrá los suyos y los mantendrá desde la pantalla |

#### 1.2 Reglas ya fijadas

- La unidad sale de `unidad_servicio`, que solo tiene estos 7 códigos: `hora`, `dia`, `alumno`, `alumno_dia`, `alumno_hora`, `grupo` y `ud`. No se inventan unidades nuevas.
- **Dinero:** `DECIMAL` en la base de datos y `decimal:2` en el modelo; nunca `float`.
- **IVA:** solo los 6 códigos del contrato fiscal: `general`, `reducido`, `superreducido`, `exento`, `tipo_cero` y `no_sujeto`. Lo vigila `FormacionIvaContratoTest`.
- **Capas:** las mismas que en el catálogo de cursos.
  - Ruta con `can:` y una Policy.
  - FormRequest para validar los datos.
  - Servicio en `app/Services/Formacion`, con transacción y bloqueo si escribe.
  - Controlador fino.
  - Vistas sin consultas a la base de datos.
- **Menú:** una entrada más en el submenú «Formación» del layout. El layout es un fichero de Javier: cambio mínimo, y se avisa en el PR.

#### 1.3 Qué incluye y qué no

- **Incluye:**
  - listado con búsqueda y filtro por unidad y por activo;
  - alta y edición;
  - activar y desactivar;
  - borrado seguro;
  - la migración de D1.1 y D1.4;
  - el seeder de servicios básicos.
- **No incluye:** la plantilla de cada curso (paso 2).

#### 1.4 Tests mínimos

- El listado se ve, y la búsqueda y el filtro funcionan.
- Alta válida. Se rechaza un nombre repetido, una unidad que no existe y un precio con 3 decimales.
- Si el servicio se usa en una plantilla, no se puede borrar ni cambiar de unidad.
- Si no se usa, sí se puede borrar.
- Un servicio desactivado no aparece entre los que se pueden elegir. Este test se escribe ya, aunque el selector llegue en el paso 2.
- Permisos: el comercial ve pero no edita, y un usuario sin permiso recibe 403.

#### 1.5 Terminado cuando

- [ ] Tests en verde: el fichero nuevo y `php artisan test` completo.
- [ ] `vendor\bin\pint --test` en verde sobre tus ficheros.
- [ ] La migración funciona con `migrate`, `migrate:rollback --step=1` y otra vez `migrate`.
- [ ] El PR dice qué cambia, que trae migración y que toca el layout, y lleva `Closes #NNN`.
- [ ] Ningún commit lleva `[skip actions]`: la CI debe ejecutarse.

#### 1.6 Errores que ya nos han pasado (que no se repitan)

| Error | Cómo evitarlo |
|---|---|
| Casilla sin campo oculto: al desmarcarla no se envía nada (#237) | `<input type="hidden" name="activo" value="0">` justo antes de la casilla, y un test que la desmarque |
| `[skip actions]` en los commits: la CI no se ejecuta y el fallo llega a `main` | No usarlo nunca. Si la CI falla por algo que no es tuyo, se dice en el PR |
| Migración con la misma fecha y hora que la de otro compañero | El nombre de la migración lleva la fecha y la hora reales del momento en que la creas |
| Tocar un fichero de otro sin avisar | Antes de tocarlo, preguntar; en el PR, avisar |

#### 1.7 Cómo pedírselo a tu agente de IA (ejemplo para todos los pasos)

Son los mensajes que le escribes a OpenCode, en orden. Espera la respuesta de cada uno antes de enviar el siguiente. Tu `AGENTS.md` ya le dice las normas del proyecto: no hace falta repetirlas.

**Mensaje 1. Entender el punto de partida (sin código)**

```text
Lee el paso 1 de <ruta>/2026-12-11_jorge_plan_modulo_formacion.md.
Después mira cómo está hecho el catálogo de cursos (CursoCatalogoController,
ConsultaCursos, CrearCurso, BorrarCurso, CursoCatalogoPolicy, sus vistas y
CatalogoCursosTest) y la tabla servicio (su migración y el modelo Servicio).
Resúmeme en 10 líneas qué existe ya y qué falta para el paso 1.
No escribas código.
```

**Mensaje 2. Las decisiones (el agente te pregunta y tú decides)**

```text
Hazme las preguntas de la sección «Decisiones» del paso 1, de una en una.
Para cada una dame las opciones, sus ventajas y sus inconvenientes en dos líneas,
y tu recomendación. Espera mi respuesta antes de pasar a la siguiente.
Si ves alguna regla de negocio que falte en el plan, pregúntamela también.
Al final, enséñame una tabla con todas mis decisiones.
```

**Mensaje 3. El plan de la tarea, por escrito**

```text
Con mis respuestas, escribe el plan de la tarea en mi carpeta de planes, fuera
del repositorio: <ruta>/issue-NNN-formacion-servicios.md. Debe llevar:
- las decisiones cerradas;
- las reglas de negocio;
- los ficheros que se crean y los que se modifican (marca los que no son míos);
- la migración;
- los tests, uno por regla y con su nombre;
- cómo probarlo a mano en el navegador.
Todavía no escribas código.
```

**Mensaje 4. La issue (la publicas tú)**

```text
Redacta el texto de la issue de GitHub: un título corto; para qué sirve, en dos
frases; las decisiones; y los criterios de aceptación como casillas. No la
publiques: la creo yo y te digo el número.
```

**Mensaje 5. La rama**

```text
La issue es la #NNN. Comprueba que el árbol de trabajo está limpio y prepara
la rama desde main actualizado:
git switch main
git pull
git switch -c feature/issue-NNN-formacion-servicios
Enséñame los comandos y su salida.
```

**Mensaje 6. Primero los tests**

```text
Escribe los tests del plan en tests/Feature/CatalogoServiciosTest.php.
Ejecútalos con: php artisan test --filter=CatalogoServiciosTest
Ahora deben fallar, porque todavía no hay código. Enséñame cuáles fallan y por qué.
```

**Mensaje 7. El código, capa a capa (de abajo arriba)**

```text
Implementa en este orden: migración, modelo, servicios, FormRequest, Policy,
controlador y rutas, vistas, y la entrada del menú.
Después de cada capa, ejecuta el filtro de tests y dime cuántos pasan.
Si necesitas tocar un fichero que no es mío, para y pregúntame antes.
```

**Mensaje 8. Las comprobaciones finales**

```text
Ejecuta y enséñame el resultado de:
1) php artisan test (completo);
2) vendor\bin\pint --test solo sobre mis ficheros de git status;
3) php artisan migrate, php artisan migrate:rollback --step=1 y php artisan migrate.
Después, prueba los tests: quita cada regla de negocio de una en una, comprueba que
falla algún test y vuelve a dejar el código como estaba. Dime qué reglas no estaban
cubiertas.
```

**Mensaje 9. La explicación, para aprender**

```text
Explícame lo que has escrito como si tuviera que defenderlo en clase:
- el recorrido de una petición: ruta → middleware → Policy → FormRequest →
  controlador → servicio → base de datos → vista;
- por qué cada regla está en la capa en la que está;
- tres preguntas que me podría hacer un revisor, con su respuesta.
Guárdalo en <ruta>/issue-NNN-explicacion.md.
```

**Mensaje 10. La documentación del módulo**

```text
Añade a docs/FORMACION.md (créalo si no existe; es de formación) una sección
«Servicios» con las reglas de negocio decididas. Una lista corta, sin código.
```

**Mensaje 11. Los commits (los haces tú)**

```text
Propón los commits: qué ficheros van en cada uno (nunca git add .) y su mensaje
con el formato feat(formacion): … (#NNN). No hagas tú los commits.
```

**Mensaje 12. El texto del PR**

```text
Redacta el PR:
- título;
- «Qué cambia», en un párrafo;
- decisiones tomadas;
- «Migraciones»: sí o no, y cuál;
- aviso si toca ficheros compartidos (el layout);
- Closes #NNN.
Corto.
```

**Mensaje 13. Cuando llegue la revisión**

```text
Me han dejado este comentario en el PR: <pegar el comentario>.
Explícame el problema, reprodúcelo con un test que falle, arréglalo y repite
las comprobaciones del mensaje 8.
```

> **Los pasos siguientes siguen el mismo guion**: cambia «paso 1» por el número de paso, y el nombre de la rama y del fichero de tests.

---

### Paso 2. Plantilla de servicios de cada curso [M]

**Para qué.** Así el comercial no se deja ninguna línea en la oferta, y las cantidades salen solas: es la decisión E8 del 3-dic. Ejemplo: Python lleva Docencia, Aula informática, Equipo informático, Manual y Coffee break.

**Depende de:** paso 1.

#### Decisiones

| # | Pregunta | Recomendación |
|---|---|---|
| D2.1 | ¿Dónde se edita la plantilla? | En una subpantalla del curso: `/formacion/cursos/{curso}/servicios`, con un enlace desde el listado y desde la edición del curso |
| D2.2 | ¿Se puede cambiar la plantilla de un curso que ya tiene ofertas? | Sí. Al crear la oferta, sus líneas se **copian** de la plantilla. Un cambio posterior en la plantilla no afecta a las ofertas ya creadas |
| D2.3 | `cantidad_defecto`: ¿es obligatoria en la unidad `ud` y debe quedar vacía en las demás? | Sí. En las demás unidades, la cantidad se calcula a partir de la edición |
| D2.4 | ¿Se puede ofertar un curso sin plantilla? | Sí, añadiendo las líneas a mano, pero la pantalla avisa |
| D2.5 | ¿Se puede añadir un servicio desactivado? ¿Qué pasa si se desactiva uno que ya está en una plantilla? | No se puede añadir. Si se desactiva uno que ya está, se queda en la plantilla, y la oferta avisa al generar las líneas |
| D2.6 | ¿Cómo se ordenan las líneas? | Con un número de `orden` que se puede editar. Sin JavaScript |
| D2.7 | ¿Puede ser «por consumo» una línea con unidad `hora` o `dia`? | Decide tú. Lo normal es que lo sean `alumno`, `alumno_dia` y `alumno_hora` |

#### Reglas ya fijadas

- Un servicio solo puede aparecer una vez en cada curso: lo impide el índice único de `curso_servicio`.
- `obligatorio` vale `true` por defecto, y entonces el comercial no puede quitar la línea.
- `por_consumo` se copia a `linea_oferta.por_consumo`.
- Al borrar un curso se borra su plantilla. `BorrarCurso` ya lo hace.

#### Tests mínimos

- Añadir, cambiar y quitar un servicio de la plantilla.
- No se puede repetir un servicio.
- `ud` sin cantidad, rechazado; `hora` con cantidad, rechazado.
- No se puede añadir un servicio inactivo.
- Las líneas salen en el orden indicado.
- Permisos.

---

### Paso 3. Ediciones de un curso [M]

**Para qué.** La oferta necesita una edición: sus alumnos, días y horas sirven para calcular las cantidades. Además, `linea_oferta.curso_edicion_id` es obligatorio, así que **la edición tiene que existir antes que las líneas**.

**Depende de:** el catálogo de cursos (hecho). Se puede hacer a la vez que el paso 2.

#### Decisiones

| # | Pregunta | Recomendación |
|---|---|---|
| D3.1 | **¿Cuándo nace la edición?** (pregunta abierta desde el 3-dic) | Antes de la oferta, en su propia pantalla, y en la oferta se elige. Más adelante, si se quiere, la oferta puede tener un atajo «crear edición» |
| D3.2 | ¿Una edición sirve para un solo cliente o para varias ofertas? | Para empezar, una edición tendrá como mucho una oferta aceptada: cursos a medida para una empresa. Las convocatorias abiertas, con alumnos sueltos, quedan para el paso 10 |
| D3.3 | Horas de la edición: ¿se copian del curso? | Sí, como valor inicial, y se pueden cambiar |
| D3.4 | `dias`: ¿se calcula a partir de las fechas o se escribe? | Se escribe, porque los días lectivos no son los días naturales. Se valida que no supere los días entre `fecha_inicio` y `fecha_fin` |
| D3.5 | Estados: hoy solo hay ALTA y BAJA. ¿Bastan? | Para empezar, sí. «Finalizada» se puede deducir de `fecha_fin`. Si quieres más estados, hace falta una migración nueva |
| D3.6 | ¿Qué se puede cambiar de una edición que ya está en una oferta enviada o aceptada? | Fechas y lugar, sí: son cambios operativos, de tipo A. Alumnos, días y horas, no, porque cambiarían las cantidades pactadas. Eso se resuelve con la liquidación (paso 9) o con una oferta complementaria |
| D3.7 | ¿Se puede borrar una edición? | Solo si no tiene líneas de oferta ni matrículas. Si tiene, se da de BAJA |
| D3.8 | ¿Quién crea las ediciones? | El administrador y el comercial con permiso para crear propuestas. ⚠️ Confirma con Javier qué permiso de la matriz de roles usar |

#### Reglas ya fijadas

- Un curso inactivo no admite ediciones nuevas: ya existe `CursoCatalogo::admiteEdicionesNuevas()`.
- `fecha_fin` no puede ser anterior a `fecha_inicio`.
- `alumnos` es el **máximo de plazas**, siempre mayor que 0.

#### Tests mínimos

- Alta y edición.
- Fechas al revés, rechazadas.
- Días por encima del intervalo, rechazados.
- No se puede crear una edición de un curso inactivo.
- Una edición usada en una oferta no se borra.
- No se cambian los alumnos de una edición que está en una oferta enviada.
- Permisos.

---

### Paso 4. Preparar el modelo para la oferta [S, migración] ⚠️

**Para qué.** Cerrar lo que quedó pendiente del 3-dic antes de construir la pantalla de la oferta. Es un PR pequeño, solo con la migración, los modelos y sus tests. **Anúnciala** a Javier: es una migración.

**Depende de:** nada; se puede hacer en cualquier momento antes del paso 5.

#### Decisiones

| # | Pregunta | Recomendación |
|---|---|---|
| D4.1 | `material` y `contrato_docencia`: ¿se retiran, como se acordó el 3-dic (E4), o se mantienen? Si se mantienen, ¿para qué? | Retirarlas: están vacías y el ERP ya gestiona aulas, almacén, compras y contrataciones externas. El `down()` las vuelve a crear igual que la #155, y la migración se niega a borrarlas si tienen datos |
| D4.2 | ¿Se añade ya `oferta.oferta_origen_id` (oferta complementaria, E6)? | Sí, ahora: admite nulos y es una clave foránea a `oferta.id`. La pantalla llegará en el paso 10 |
| D4.3 | **Numeración de ofertas:** `numero` + `version`, con índice único. ¿Qué formato se muestra? ¿Se reinicia cada año? | Usar el mismo patrón que la numeración de encargos (`App\Support\NumeracionEncargos`: secuencia con `lockForUpdate`). Se muestra `OFE-AAAA-NNNN v2` |
| D4.4 | `oferta.proveedor_id` (clave foránea a `empresas`): ¿qué es? | Pregúntatelo. Si no hay proveedor externo en la oferta, que admita nulos o que se quite. Una columna obligatoria sin un significado claro bloquea el alta |
| D4.5 | `oferta.encargo_id`: ¿cuándo se rellena? | Al leer que el encargo está aceptado (paso 7) |
| D4.6 | `oferta.anticipo_pago` (porcentaje, de 0 a 100): ¿se pide ya en la oferta? | Se guarda, pero no se factura hasta la tarea de anticipos de Rodrigo (paso 10). ⚠️ Avisa a Rodrigo |

#### Tests mínimos

- La migración funciona con `migrate`, `rollback` y otra vez `migrate`, también con datos.
- La retirada se niega si las tablas tienen datos.
- La numeración no se repite cuando se crean dos ofertas a la vez: está bloqueada.
- `oferta_origen_id` admite nulos y la clave foránea funciona.

---

### Paso 5. La oferta en borrador [L]: en dos PR

**Para qué.** Es la pantalla del comercial: la decisión E7. Se construye con los componentes del ERP (`x-erp.formulario`, `x-erp.tabla`, `x-erp.modal`, `x-erp.selector-relacion`, `x-erp.estado` y `x-erp.aviso`). La pantalla de propuestas de Javier sirve de **referencia**, pero no se copia.

**Depende de:** pasos 1, 3 y 4. El 5b depende también del paso 2.

- **5a. Cabecera, líneas a mano y resumen:**
  - cabecera: cliente (`empresas`), descripción y anticipo;
  - edición;
  - líneas: servicio, detalle, cantidad, precio, IVA y su motivo, y si es «por consumo»;
  - resumen: base, cuota por tipo y total.
- **5b. Líneas desde la plantilla:** al elegir la edición, se generan las líneas a partir de la plantilla del curso, con la cantidad calculada. Hay un botón «Recalcular cantidades».

| Unidad | Cantidad |
|---|---|
| `hora` | horas de la edición |
| `dia` | días |
| `alumno` | alumnos |
| `alumno_dia` | alumnos × días |
| `alumno_hora` | alumnos × horas |
| `grupo` | 1 |
| `ud` | `cantidad_defecto` |

#### Decisiones

| # | Pregunta | Recomendación |
|---|---|---|
| D5.1 | ¿Una oferta puede llevar varias ediciones? El modelo lo permite: cada línea tiene su edición | Para empezar, una. Varias más adelante: el nombre del concepto ya distingue la edición |
| D5.2 | ¿Quién crea ofertas y qué ofertas ve cada comercial? | Los mismos permisos que las propuestas, y el comercial solo ve las de sus clientes. ⚠️ Pregunta a Javier cómo se aplica `AlcanceConsultora` |
| D5.3 | ¿Admite el borrador líneas sin precio? ¿Se puede poner precio 0? | En el borrador, sí. Para **enviar**, todas las líneas necesitan precio mayor que 0 y cantidad mayor que 0 (regla del 3-dic) |
| D5.4 | Recalcular (sin JavaScript): ¿se pisan las cantidades cambiadas a mano? | Un botón «Recalcular cantidades desde la edición», con confirmación, que recalcula todas. Es más sencillo que guardar qué cantidades se han tocado a mano |
| D5.5 | Quitar una línea opcional: ¿se borra o se marca `vigente = false`? | En el borrador, se borra. `vigente` sirve para conservar el historial entre versiones (paso 6) |
| D5.6 | ¿Se copian el precio y el IVA por defecto del servicio (D1.4)? | Sí, si existen. El comercial los puede cambiar |

#### Reglas ya fijadas

- La oferta solo se edita mientras está en BORRADOR.
- Una línea `exento`, `tipo_cero` o `no_sujeto` necesita su motivo (`iva_motivo`). Sin motivo no se puede facturar.
- El resumen se calcula con `CalculadoraFactura::calcular()` y `Dinero`: el mismo cálculo que la factura, así que todo cuadra al céntimo. **Nunca `float`.**
- No se puede quitar una línea obligatoria de la plantilla.
- No hay consultas a la base de datos en las vistas Blade: lo vigila un test del ERP.

#### Tests mínimos

- **Ejemplo de PRL:** base 1.480,00, cuota 60,60 y total 1.540,60.
- **Ejemplo de Python** (15 alumnos, 15 días de 4 h): Docencia 60, Aula 60, Equipo 15, Manual 15 y Coffee break 225.
- No se puede quitar una línea obligatoria.
- Una línea exenta sin motivo, rechazada.
- Una oferta ENVIADA no se puede editar.
- Un comercial no ve las ofertas de otros clientes.

---

### Paso 6. Enviar la oferta al ERP [M] ⚠️

**Para qué.** Que la oferta se convierta en una propuesta del ERP, para que siga el circuito normal: presentarla, aceptarla, el encargo, el proyecto y la factura. Son las decisiones E2 y E3.

**Depende de:** paso 5a.

**Qué se hace.** Un servicio `EnviarOferta::enviar(int $ofertaId): int` que, en una transacción:

1. lee la oferta y sus líneas vigentes;
2. monta el array de la tabla siguiente;
3. llama a `GuardarPropuestaService::crear()`;
4. guarda `oferta.propuesta_id` y pasa la oferta a ENVIADO.

| Clave | Valor |
|---|---|
| `titulo` | `oferta.descripcion` |
| `es_formacion` | `true` |
| `destinatarios` | `[['empresa_id' => oferta.cliente_id]]` |
| `conceptos[]` | **Uno por línea vigente**, sin partidas |
| `…concepto` | «Edición · servicio», por ejemplo «PRL básico (1-3 dic) · Docencia» |
| `…descripcion` | `detalle`. Si la línea es por consumo, el texto «Importe estimado para 15 alumnos; se facturará según alumnos reales a 8,00 €/alumno» |
| `…cantidad`, `…precio_unitario` | Texto con 2 decimales: `"20.00"`. Nunca `float` |
| `…unidad` | `unidad_servicio.codigo` |
| `…iva_codigo`, `…iva_motivo` | Los de la línea |
| `…ref_origen` | `"linea_oferta:{id}"`: así se encuentra después la línea en la factura y en la liquidación |
| `…por_consumo` | `linea_oferta.por_consumo` |

> **Antes de escribir el adaptador**, pide a tu agente que lea `GuardarPropuestaService::crear()` y sus validaciones y que compruebe que el nombre de cada clave coincide. Si Javier cambia su formato, tu test te avisará.

#### Decisiones

| # | Pregunta | Recomendación (acordado el 3-dic: confírmalo) |
|---|---|---|
| D6.1 | **Versión 2 de una oferta** | Si la propuesta del ERP sigue en borrador, se llama a `actualizar()`. Si ya se presentó, se llama a `crear()` y se cancela la anterior con `CancelarPropuestaService`. Si ya se aceptó, **no se permite**: el cambio va por liquidación o por oferta complementaria |
| D6.2 | ¿La versión 2 es una fila nueva de `oferta` (mismo `numero`, `version` + 1)? | Sí: lo sugiere el índice único `(numero, version)`. La versión anterior pasa a SUSTITUIDO |
| D6.3 | ¿El texto de las líneas por consumo y el nombre de cada concepto te parecen bien? | Ajústalos a tu gusto, pero el cliente tiene que leer que esa línea se factura según lo real |

#### Reglas ya fijadas

- `GuardarPropuestaService` necesita un usuario con sesión iniciada, así que el envío se hace desde la pantalla, nunca en segundo plano.
- No se cambia el código de Javier. Si falta algo, se le pide.

#### Tests mínimos

- **El más importante:** el ejemplo de PRL enviado crea una propuesta con base 1.480,00, cuota 60,60 y total 1.540,60. La propuesta tiene `es_formacion = 1` y no se puede editar desde comercial.
- Las tres variantes de la versión 2.
- Si falla el ERP, la oferta sigue en BORRADOR: es una transacción.

---

### Paso 7. Estados de vuelta y enlaces al ERP [S]

**Para qué.** Que la oferta sepa qué ha pasado en el ERP y que el coordinador pueda ir directamente al proyecto.

**Depende de:** paso 6.

**Qué se hace.** Formación lee la propuesta y su encargo:

| En el ERP | La oferta pasa a |
|---|---|
| Encargo aceptado | ACEPTADO, y se guarda `oferta.encargo_id` |
| Encargo rechazado | RECHAZADO |
| Propuesta cancelada por una versión nueva | SUSTITUIDO |

Además, desde la oferta y desde la edición hay enlaces a la propuesta, al encargo y al proyecto.

#### Decisiones

| # | Pregunta | Recomendación |
|---|---|---|
| D7.1 | ¿Cuándo se lee el estado? | Al abrir la oferta y con un botón «Actualizar estado». Nada automático por ahora |
| D7.2 | Si la oferta se rechaza, ¿la edición pasa a BAJA? | No automáticamente. Lo decide quien gestiona la edición |

#### Tests mínimos

- Una prueba por cada estado de la tabla.
- Los enlaces apuntan a la ruta correcta.
- Un usuario que no ve el encargo no ve el enlace.

---

### Paso 8. Alumnos y matrículas [M/L] ⚠️

**Para qué.** Saber quién hace el curso. Es la base para la liquidación por alumnos reales.

**Depende de:** paso 3. Se puede hacer a la vez que los pasos 5 a 7.

#### Decisiones

| # | Pregunta | Recomendación |
|---|---|---|
| D8.1 | **Protección de datos:** hoy el NIF, la dirección y el email del alumno se guardan en claro. El ERP cifra los datos de `personas` (#84, con `ERP_PII_KEY` e índices ciegos) | Usar el mecanismo que ya tiene el ERP. ⚠️ Pregunta a Javier cómo reutilizarlo, sin copiar su código |
| D8.2 | ¿Se puede matricular a un alumno en una edición cuya oferta no está aceptada? | No: solo en ediciones con la oferta ACEPTADA |
| D8.3 | ¿Se puede matricular por encima del máximo de plazas? | No; o sí, con un aviso. Decide tú |
| D8.4 | ¿Qué significa cada estado de matrícula (EN CURSO, ACEPTADA, CANCELADA)? ¿Cuáles cuentan como «alumno real»? | Pregúntatelo: es la base del paso 9 |
| D8.5 | `fecha_pago`: ¿para qué sirve si paga la empresa? | Solo para las convocatorias abiertas (paso 10). Ahora, vacía |
| D8.6 | ¿Se valida el formato del NIF o NIE? | Sí, con la letra de control |

#### Tests mínimos

- Alta de un alumno, con el NIF único y validado.
- Un alumno no se matricula dos veces en la misma edición.
- No se puede matricular en una edición sin la oferta aceptada.
- El límite de plazas.
- Cancelar una matrícula.
- Permisos.

---

### Paso 9. Liquidación por consumo [M] ⚠️

**Para qué.** Facturar los manuales y los coffee breaks según los alumnos reales: la decisión E5. El presupuesto aceptado nunca se cambia.

**Depende de:** pasos 6, 7 y 8. El servicio de Rodrigo ya está en `main`.

**Qué se hace.** Una pantalla en la edición, «Confirmar cantidades reales», que:

1. llama a `ConsultaConsumoEncargo::lineas($encargoId)`, que da cada línea por consumo con su `clave` y su `ref_origen`;
2. propone la cantidad real según la unidad:

   | Unidad | Cantidad que se propone |
   |---|---|
   | `alumno` | alumnos reales |
   | `alumno_dia` | alumnos reales × días |
   | `alumno_hora` | alumnos reales × horas |
   | otras | la cantidad aceptada |

3. deja que el coordinador corrija las cantidades;
4. llama a `RegistrarConsumo::registrar($encargoId, [clave => cantidad])`.

#### Decisiones

| # | Pregunta | Recomendación |
|---|---|---|
| D9.1 | **¿Qué es un alumno real: matriculado o asistente?** (pregunta abierta desde el 3-dic) | Matriculado con matrícula ACEPTADA, mientras no haya control de asistencia |
| D9.2 | ¿Cuándo se puede liquidar? | Desde la `fecha_fin` de la edición y mientras no haya una factura emitida. Esto último ya lo impide el servicio de Rodrigo |
| D9.3 | ¿Quién liquida? | El coordinador o el administrador. ⚠️ Decide el permiso con Javier y con Rodrigo |

#### Reglas ya fijadas (del servicio de Rodrigo)

- Se envían **todas** las líneas por consumo a la vez: no puede faltar ninguna ni sobrar ninguna.
- Las cantidades llegan como texto o como entero, con 2 decimales como mucho. Nunca `float`.
- Volver a registrar sustituye lo anterior, y el borrador de la factura se regenera solo.

#### Tests mínimos

- **Con 18 alumnos:** 18 manuales y 54 coffee breaks. La factura sale con base 1.540,00, cuota 65,16 y total 1.605,16.
- No se puede liquidar antes del final de la edición.
- Si hay una factura emitida, se muestra el error del servicio de Rodrigo.

---

### Paso 10. Más adelante (si sobra tiempo)

- **Oferta complementaria** (E6): una oferta con `oferta_origen_id` que genera su propio encargo y su propia factura. No necesita nada del ERP.
- **Itinerarios:** pantalla de `itinerario_catalogo` e `itinerario_curso`.
- **Asistencias y diplomas.** Si se hacen, D9.1 puede pasar a «asistente».
- **Convocatorias abiertas:** alumnos que se apuntan y pagan por su cuenta. Cambia a quién se factura. ⚠️ Rodrigo.
- **Anticipos:** `oferta.anticipo_pago` con la tarea de anticipos de facturación. ⚠️ Rodrigo.

---

## 4. Resumen de las preguntas abiertas que solo puedes cerrar tú

| # | Pregunta | Paso |
|---|---|---|
| D3.1 | ¿Cuándo nace la edición? | 3 |
| D3.2 | ¿Una edición es para un solo cliente? | 3 |
| D4.1 | ¿Se retiran `material` y `contrato_docencia`? | 4 |
| D4.3 | ¿Qué formato tiene el número de las ofertas? | 4 |
| D4.4 | ¿Qué es `oferta.proveedor_id`? | 4 |
| D5.1 | ¿Una o varias ediciones por oferta? | 5 |
| D8.1 | ¿Cómo se protegen los datos de los alumnos? ⚠️ Javier | 8 |
| D8.4 / D9.1 | ¿Qué es un alumno real? | 8 y 9 |
| — | Tratamiento fiscal real de cada servicio: lo valida la asesoría | 5 |

Cuando cierres una, apúntala en `docs/FORMACION.md` y en la issue del paso.
