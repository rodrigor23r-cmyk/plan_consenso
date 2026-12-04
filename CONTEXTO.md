# plan_consenso: contexto del proyecto

> Documento para retomar el trabajo en otro ordenador o en otra sesión. Recoge lo que **no** está en `modelo_presupuestos.sql` ni en `contrato_servicio_general.php`:
> - quién es quién;
> - las reglas de negocio y su porqué;
> - el algoritmo de cálculo;
> - las decisiones tomadas y las descartadas;
> - el estado del ERP;
> - cómo se prueba todo;
> - lo que queda pendiente.
>
> Última actualización: 2026-12-03.
>
> **2026-12-03: SOLUCIÓN FORMACIÓN ↔ ERP (sustituye a la fase 2).** Hechos: el cliente quiere el **IVA independiente por servicio** (también en el ERP); la PR #155 se fusionó el 3-dic **con los casts `float`** sin corregir; Javier publicó `docs/DISENO_IVA_POR_PARTIDA.md` (#173, solo diseño): IVA en cada **línea económica** (la partida o, si el concepto no tiene partidas, el concepto), con tratamiento sujeto/exento/no_sujeto + motivo, cálculo agrupado como `CalculadoraFactura`, snapshot `version_fiscal: 2`, y sin habilitar propuestas mixtas hasta que facturación sepa facturarlas. El usuario aclara: los presupuestos los hace el **comercial**; el **coordinador** ejecuta (aulas, almacén, compras); **no hay presupuestos mixtos** (curso + consultoría). Un curso con docencia, aula, manuales y coffee break NO es mixto. Decisiones:
> - **E1 (opción a):** un presupuesto de formación se hace entero en la pantalla de formación; los demás en la del ERP. Descartadas: b) un presupuesto con dos editores (botón "Añadir curso" en la propuesta del ERP), c) bloque de formación incrustado en el formulario de Javier, d) la pantalla de formación vendiendo todo. Motivo: no hay presupuestos mixtos.
> - **E2:** formación crea la propuesta con `GuardarPropuestaService::crear()/actualizar()` y manda **un concepto SIN partidas por cada línea de servicio**: el ERP crea un trabajo por concepto (la lista de tareas del coordinador) y la factura saca una línea por concepto (el IVA de cada servicio).
> - **E3 (I1 dentro del diseño #173):** IVA, unidad y datos fiscales en cada línea económica; formación pide además `ref_origen` (`linea_oferta:ID`, porque los conceptos cambian de id en cada guardado: `GuardarPropuestaService` desactiva todos y los recrea) y `por_consumo` en los conceptos. La puerta del diseño (facturación debe saber facturar v2) es el camino crítico de Rodrigo.
> - **E4:** recursos en el ERP (espacios, almacén, compras, contrataciones externas, gastos por trabajo o proyecto). Las tablas `material` y `contrato_docencia` de Jorge se retiran.
> - **E5 (B1):** cambios de cantidad = **liquidación por consumo** en las líneas `por_consumo` (cantidad real × precio aceptado), registrada en facturación; la versión aceptada nunca se modifica. Cambios operativos: solo en la ejecución.
> - **E6 (C1):** cambios de alcance = oferta complementaria (`oferta.oferta_origen_id`) → encargo nuevo. Ampliación sobre el mismo encargo (C2), más adelante.
> - **E7 (R2):** pantalla de oferta propia de Jorge con componentes `x-erp.*`; la de Javier, solo como referencia.
> - Se mantienen D1, D3, D4 (P1-P5) y D5. D2 (un IVA por oferta) queda anulada. Peticiones a Javier: P1-P5 + P6 (`unidad`, `ref_origen`, `por_consumo` dentro de #173).
> - **E8 (plantilla por curso):**
>   - **La tabla nueva `curso_servicio`** dice qué servicios lleva normalmente cada curso del catálogo: `obligatorio` (bool, true), `cantidad_defecto` (decimal, nulos, solo unidad `ud`), `por_consumo` (bool, false) y `orden`. Lleva `id` y un índice único (curso, servicio), porque Eloquent no maneja claves primarias dobles.
>   - **El usuario y Jorge estaban abrumados,** así que se preparó una versión mínima: `bandeja/2026-12-03_jorge_plantilla_minima.md`. Es una sola PR, sin depender de las PR 1 y 2: `foreignId()->constrained()`, el modelo `CursoServicio` con un `belongsTo` a servicio, `CursoCatalogo::curso_servicios()` ordenada por `orden`, y 1 test. Probada: 681 tests en verde sobre `main`, también sobre las PR 1 y 2, y en MySQL 8.4. Sustituye a la PR 3 de `jorge_primeros_pasos`. Las PR 1 y 2 pueden esperar: la 1, hasta instalar en un servidor real; la 2, hasta empezar la pantalla de oferta.
>   - **Al elegir el curso**, la oferta copia cada fila a `linea_oferta`, con la cantidad calculada según la unidad (hora → horas, dia → días, alumno → alumnos, alumno_dia → alumnos × días, alumno_hora → alumnos × horas, grupo → 1, ud → `cantidad_defecto` o la escribe el comercial). El comercial solo revisa y pone los precios.
>   - **Los recursos de cada curso** (aula informática, impresoras...) se configuran con datos, no programando.
>   - **Lo que el comercial no decide:** si el aula es propia o alquilada lo decide el coordinador en el ERP.
>   - **Más adelante (decidido el 2026-12-03):** `servicio.precio_referencia` (precio de venta, nunca coste, decimal) y `servicio.iva_defecto` (referencia a `tipo_iva`, cuando se acuerde el contrato fiscal). Se copian a la línea al generarla desde la plantilla, y el comercial los puede cambiar. Esto no contradice los precios a mano del 2026-11-19: el precio sigue siendo de cada línea.
>   - **Sin decidir:** usar `necesidades_logisticas_propuesta` del ERP, que solo admite una necesidad por propuesta.
>
> Documentos en `bandeja/`: `2026-12-03_formacion_erp_solucion.md` (para todos), `_para_javier.md`, `_para_jorge.md`, `_para_rodrigo.md`, y `2026-12-03_jorge_primeros_pasos.md`: PR 1 (catálogos en migración, que sustituye a la fase 1, con `DB::transaction`, porque sin ella un `down()` que choca con una FK deja catálogos a medio borrar) y PR 2 (casts `decimal:2`, retirar `material` y `contrato_docencia` con una protección si tienen datos, `por_consumo`, `oferta_origen_id`) y PR 3 (`curso_servicio`, E8). Las tres probadas en una copia: 685 tests en verde y MySQL 8.4 con migrate, rollback y migrate. Ejemplo de PRL: aceptado 1.480,00 + 60,60 = 1.540,60; liquidado con 18 alumnos, 1.540,00 + 65,16 = 1.605,16. Preguntas abiertas: cuándo nace la edición, convocatorias abiertas, alumno real (matriculado o asistente), tratamiento fiscal (asesoría), anticipo con liquidación.
>
> **2026-12-02: PR #155 de Jorge y DECISIONES DE INTEGRACIÓN (fase 2).** El modelo vigente es la PR #155 del ERP (revisada: CI verde, 672 tests, MySQL 10/10; falta pasar los casts de dinero de `float` a `decimal:2`). Las versiones anteriores están en `antiguo/`. Criterios del usuario: 1) **mínima fricción** entre el ERP y formación; 2) **Jorge es el dueño de formación**, y lo que el ERP haga de formación por su cuenta se corrige. Decisiones:
> - **D1:** formación crea la propuesta llamando a `GuardarPropuestaService::crear()` del ERP (conceptos = ediciones, partidas = líneas, `es_formacion => true`) y guarda el id en `oferta.propuestas_id`. **El contrato v0.5 y el simulador quedan como referencia; ya no se usan.**
> - **D2:** **un solo tipo de IVA por oferta** (0, 4, 10 o 21; fuera el 5 %), porque la propuesta del ERP tiene el IVA en la cabecera. Para mezclar tipos, dos ofertas. Se puede deshacer: la factura del ERP ya admite IVA por línea.
> - **D3:** versión 2 de una oferta: si la propuesta está en borrador → `actualizar()` sobre la misma; si ya se presentó → `crear()` una nueva y cancelar la anterior (el ERP **no tiene operación para cancelar**: se le pide a Javier); con un encargo aceptado → no se permite.
> - **D4:** la UI de formación que Javier añadió a las propuestas (#133) se quita; la columna `propuestas.es_formacion` se queda y solo la pone formación; se quita la plantilla JS "Formación corporativa"; el ERP no deja editar desde su formulario las propuestas con `es_formacion = 1` (en el controlador, no en `PoliticaEdicionPropuesta`).
> - **D5:** presentar, aceptar y rechazar siguen en el ERP.
>
> Detalle, pros y contras y mensaje a Javier (peticiones P1-P5): `bandeja/2026-12-02_fase2_acuerdo_con_javier.md`. Fase 1 (catálogos en una migración, sin el 5 %): `bandeja/2026-12-02_fase1_catalogos_en_produccion.md`.
>
> **⚠️ CAMBIO DE RUMBO (2026-11-19).** Formación es un trabajo **en grupo**, y el modelo de datos lo ha creado **Jorge** (`Jorge_modelo.sql`). El usuario se adapta a él.
> - **Precios escritos a mano en cada línea** (`linea_presupuesto.precio_unitario`). La tarifa por alumno, el reparto y el mínimo de las secciones 3 y 4 quedan **aparcados**.
> - Al modelo de Jorge se le piden solo los cambios mínimos para generar el `Documento`: ver `PETICION_CAMBIOS_JORGE.md`.
> - Las deficiencias de su modelo se mejorarán **cuando el módulo esté integrado en el ERP general**.
> - **El contrato, el simulador y `entrega_erp/` siguen valiendo:** no dependen de las tablas.
> - `modelo_presupuestos.sql` (v0.5) queda como referencia de un diseño más completo, no como el modelo del grupo.
>
> **2026-11-20: Jorge entrega `Formacion_02.sql`**, que sustituye a `Jorge_modelo.sql`. Renombra `presupuesto` → `oferta` (`linea_oferta`, `estado_oferta`) y aplica casi toda la petición. Probado en MySQL 8.4 con `herramientas/prueba_formacion_02.sql`: genera las líneas del ejemplo (total 1.480,00).
> - ✅ A2 (`AUTO_INCREMENT`), B1 (`tipo_iva`, sin `codigo`: se usa `UPPER(nombre)`; porcentaje entero), B2 (`unidad_servicio` con los 7 valores), B4 (`ref_erp` + `version`), estados de la oferta (con SUSTITUIDO en vez de ANULADO).
> - ⚠️ A1 a medias: ya admite tildes, pero `curso.nombre` y `descripcion` siguen en 45 (ERROR 1406 con un nombre de 49).
> - ⚠️ B3 como `cliente.referencia_externa` VARCHAR(45): funciona convirtiéndolo a entero, pero no admitirá FK a `empresas`.
> - ❌ `estado_curso` es ALTA/BAJA, no Previsto/En curso/Finalizado/Cancelado: no sirve para los eventos de inicio y fin (hitos).
>
> **2026-11-24: Jorge entrega `Formacion_03.sql`, un rediseño que sustituye a la 02.** Probado en MySQL 8.4 con `herramientas/prueba_formacion_03.sql`: la consulta del `Documento` sigue dando 1.480,00.
> - **Lo nuevo y bueno:** usa las tablas del ERP (`empresas`, `personas`, `usuarios` y `encargos`, como tablas "externas" de solo `id` BIGINT), así que desaparecen `cliente`, `empleado` y `usuario`. `oferta.cliente_id` es ya una FK a `empresas`. Hay catálogo reutilizable (`curso_catalogo` → `curso_edicion`), itinerarios (certificados de profesionalidad: `itinerario_catalogo` ↔ `itinerario_curso`, con `familia_profesional` y `nivel_curso`), y docentes en `personas` (`contrato_docencia.personas_id`). Desaparece `modulo`: lo que antes era un módulo pasa a ser un curso del catálogo, y el itinerario agrupa cursos.
> - ❌ **Regresión de `AUTO_INCREMENT`** en `servicio`, `linea_oferta`, `alumno`, `material` y `matriculacion` (ERROR 1364).
> - ❌ **`matriculacion`: el UNIQUE es solo `(alumno_id)`**: un alumno solo puede matricularse UNA vez en toda su vida (ERROR 1062 con dos ediciones). Debe ser `(alumno_id, curso_edicion_id)`.
> - ❌ **`oferta.encargos_id` es NOT NULL**, pero en el ERP el encargo nace al ACEPTAR (`AceptarPropuestaService`) y exige una `propuestas` del ERP (`encargos.propuesta_id` NOT NULL). Un borrador no puede tener encargo: tiene que admitir NULL.
> - ⚠️ `curso_catalogo.nombre` sigue en 45 (ERROR 1406). `estado_curso` sigue en ALTA/BAJA. `alumno.empresas_id` es NOT NULL, pero su comentario dice "puede no pertenecer a ninguna". `oferta.proveedor_id` (→ `empresas`): falta saber qué significa. Hay columnas con tilde (`servicio.descripción`, `itinerario_catalogo.descripción`); `servicio.descripción` sustituye a `tipo` y su comentario sigue diciendo "Tipo, ámbito o sección". Las FK se llaman `usuarios_id`, `empresas_id`… y en el ERP la convención es `empresa_id`, `persona_id`. `persona_id_created` es INT, pero `personas.id` es BIGINT. Hay 46 avisos de "display width" (inofensivos).
> - **Al pasarlo a migraciones:** NO crear las tablas externas ni insertar las 5 filas de `empresas` (son datos de prueba de Workbench).
> - **Contrato:** todos los datos del `Documento` salen de sus tablas.
>   - **Decisión del usuario (2026-11-24): la interfaz `ServicioGeneral` sigue siendo VÁLIDA** aunque el PR #39 la borrara del ERP. Formación crea la propuesta del ERP con `registrarPresupuesto` y guarda la referencia en `oferta.ref_erp`.
>   - El encargo nace al aceptar, y el evento `PresupuestoAceptado` no trae su id: se obtiene por `encargos.propuesta_id`. Por eso `oferta.encargos_id` tiene que admitir NULL; o sobra, porque se deduce de `ref_erp`.
>   - **Hay que restaurarla en el ERP:** todo es recuperable de `276a408^`, en `ERP_consultoria/app/...` (la estructura antigua, con subcarpeta): `app/Contratos/ServicioGeneral/*`, `Services/Integraciones/ServicioGeneralErp.php`, el bind en `AppServiceProvider` y `IntegracionServicioGeneralErpTest`.
>   - Siguen en el ERP las columnas de la migración `2026_11_19_100000` (`partidas_concepto_propuesta.ref_origen`, `porcentaje_iva`, y el precio con 4 decimales en `partidas_concepto_propuesta` y `lineas_factura`). Pero la tabla `integracion_formacion_documentos` la borra la migración de retirada: hará falta una migración NUEVA que la vuelva a crear.
>
> **2026-11-24 (tarde): Jorge entrega `Formacion_04.sql`, que corrige la 03.** Probado en MySQL 8.4 con `herramientas/prueba_formacion_04.sql`: la consulta del `Documento` da 1.480,00.
> - ✅ **Arreglado:** vuelve el `AUTO_INCREMENT` en todas las tablas. `oferta.encargos_id` admite NULL (se puede crear una oferta en borrador sin encargo). Se corrigen los comentarios de `curso_edicion`, que hablaban de "módulo". `proveedor_id` y `cliente_id` tienen comentario.
> - ❌ **Nuevo bloqueante: desaparece `oferta.ref_erp`.** Hace falta para guardar la referencia que devuelve `registrarPresupuesto` ('PRE-2026-0457'). Sin ella:
>   - no se puede mandar una versión nueva, porque el contrato exige pasar `refExterna`;
>   - no se puede llamar a `anular($refExterna, …)`;
>   - no se puede encontrar el encargo por `encargos.propuesta_id`.
>
>   `encargos_id` no la sustituye, porque el encargo solo existe tras aceptar. Hay que devolverla, como VARCHAR(40) NULL, porque el contrato garantiza que la referencia cabe en 40 caracteres.
> - ❌ **El UNIQUE de `matriculacion` está mal arreglado.** Ahora es `(id, alumno_id)`, y como `id` ya es único, no restringe nada. Ya se puede matricular a un alumno en otra edición, pero también DOS veces en la misma (probado: no da error). Tiene que ser `(alumno_id, curso_edicion_id)`.
> - ⚠️ **Siguen igual:**
>   - `curso_catalogo.nombre` está en 45 (ERROR 1406);
>   - `estado_curso` sigue en ALTA/BAJA;
>   - `alumno.empresas_id` es NOT NULL, aunque su comentario dice "puede no pertenecer a ninguna" (ERROR 1048 con un particular);
>   - siguen las columnas con tilde (`servicio.descripción`, cuyo comentario sigue diciendo "Tipo, ámbito o sección", e `itinerario_catalogo.descripción`);
>   - las FK siguen en plural (`usuarios_id`, `empresas_id`…);
>   - `persona_id_created` sigue siendo INT;
>   - `proveedor_id` tiene comentario ("id del proveedor"), pero sigue sin estar claro qué empresa es;
>   - el comentario de `encargos_id` dice "para obtener el prefijo de referencia": hay que preguntar a Jorge qué entiende por ello.
> - ⚠️ **Prueba de que las tildes dan guerra:** si el .sql se carga sin `--default-character-set=utf8mb4`, la columna se crea con el nombre corrupto y `INSERT … (\`descripción\`)` falla con ERROR 1054.
> - Las tablas externas ahora llevan `AUTO_INCREMENT`: da igual, porque al migrar NO se crean.
>
> **DECISIÓN del usuario (2026-11-24): formación va DENTRO del proyecto del ERP, como una migración más (misma app y misma BD).** En vez de `oferta.ref_erp` (texto), se usa **`oferta.propuesta_id` BIGINT UNSIGNED NULL, con FK a `propuestas.id`**: es NULL en borrador y se rellena con lo que devuelve `registrarPresupuesto`. Revisión del contrato hecha (todavía NO aplicada a `contrato_servicio_general.php`):
> - **Cambiar referencias de texto por ids.**
>   - `registrarPresupuesto` → devuelve `int` (`propuestas.id`).
>   - `Documento.refExterna` → `?int $propuestaId`.
>   - `anular(int $propuestaId, …)`.
>   - `PedidoRegistrado` → `propuestaId` + `encargoId` + `empresaId`.
>   - En los eventos: `presupuestoRef` → `propuestaId`. `PresupuestoAceptado` y `PresupuestoRechazado` añaden `encargoId`, y así se rellena `oferta.encargos_id`. `PedidoPagado` → `encargoId`.
> - **Corrección:** el encargo NO nace al aceptar. Lo crea `AceptarPropuestaService::aceptar()` al presentar la propuesta a un destinatario (`decision` = 'pendiente', propuesta → 'presentada'). `decidir()` lo acepta o lo rechaza después. Hay UN encargo por destinatario (el UNIQUE de `propuesta_id` se quitó). Por eso conviene que el evento traiga `encargoId`, en vez de buscarlo por `propuesta_id`.
> - **`integracion_formacion_documentos` sobra:** no hay que recrearla. La relación la guarda `oferta.propuesta_id`. El ERP solo necesita saber qué propuestas son de formación, para lanzar los eventos y bloquear su edición: basta con añadir `propuestas.origen` (y opcionalmente `referencia_origen`), que ya pedía el contrato. La versión consecutiva sale de `propuesta_versiones`, y el cliente, de `propuestas.empresa_id`.
> - **La regla 6 cambia:** formación puede tener FK (solo de lectura) a `empresas`, `personas`, `usuarios`, `propuestas` y `encargos`, pero nunca escribe en ellas: lo hace a través de `ServicioGeneral`. El ERP no lee las tablas de formación.
> - **Se pierde** la vía "si algún día se separan las aplicaciones, la interfaz pasa a HTTP". Se acepta.
> - **Queda obsoleto:** el simulador, la implementación falsa y "retirar sus tablas de formación" (ya lo hizo el PR #39). No hay choques de nombre entre las tablas de Jorge y las del ERP.
> - **Jorge** tiene que añadir una tabla de prueba `propuestas (id)` en Workbench, igual que `encargos`, y en `oferta` la columna `propuesta_id` NULL con su FK.
>
> **Lo que le falta al modelo de formación (04) además del contrato** (análisis del 2026-11-24; detalle en la conversación de ese día):
> - **Para que el contrato funcione:**
>   - inscripciones en convocatoria abierta (`registrarPedido`): no hay precio por plaza ni pagador en `matriculacion`, ni enlace al encargo o pedido;
>   - el alumno particular no tiene NIF ni email, que pide `Cliente::particularNuevo`;
>   - `estado_matricula` no tiene "pendiente de pago" ni "confirmada";
>   - `estado_curso` no tiene los estados de los eventos (iniciada, finalizada, cancelada);
>   - no está claro cómo pasa la edición de la oferta al evento (`propuestaId`, grupo n de N): la edición existe ANTES de aceptar (`linea_oferta.curso_edicion_id` NOT NULL), y el contrato decía que se crea AL aceptar;
>   - `linea_oferta.cantidad` es INT (no admite 7,5 horas);
>   - `oferta.numero` no tiene UNIQUE, y su comentario dice "de la factura";
>   - `anticipo_pago` no viaja en el `Documento`.
> - **Por estar dentro del ERP:**
>   - convenciones: FK en singular, sin tildes, tablas en singular frente al plural del ERP;
>   - `persona_id_created`/`updated` son INT y no tienen FK;
>   - faltan datos del alumno (DNI, email, teléfono…);
>   - `lugar` es texto libre;
>   - los costes de `material` y `contrato_docencia` podrían enlazar con compras y facturas de proveedor del ERP (opcional);
>   - los estados y catálogos tienen que ir en seeders;
>   - faltan permisos y roles en el sistema de accesos del ERP.
>
> **2026-11-26: Jorge LLEVA LA BATUTA de formación** y entrega las migraciones de Laravel (`migrate/`, 18 ficheros, fechados `2026_11_26_0000xx`) y `FormacionInicialSeeder.php`, que sustituyen a los `.sql`. Para los modelos usará reliese/laravel. El usuario le orienta; Jorge aprende chocando con los problemas. Probado sobre una copia del ERP (HEAD `24f5ab0`) en la base desechable, con `herramientas/prueba_migraciones_jorge.sql`.
> - ✅ **Migran sobre el ERP real:** se aplican, se deshacen (rollback) y se vuelven a aplicar sin errores, y el seeder funciona. Aplica `oferta.propuestas_id`, que es NULL y tiene FK a `propuestas`. `alumno` añade `nif` (único) y `email`, y `empresas_id` admite NULL. Desaparecen las tildes. `curso_catalogo` gana familia profesional y nivel. Total del ejemplo: 1.480,00.
> - ❌ **Rompe los tests del ERP (SQLite en memoria):** el índice `uq_nombre` está repetido en `unidad_servicio` y `tipo_iva`, y en SQLite el nombre de un índice es único en toda la base de datos. Cambiándolo, pasan los 487 tests.
> - ❌ **Siguen o aparecen errores:**
>   - `matriculacion` sigue con el UNIQUE `(id, alumno_id)`: la misma alumna entra dos veces en la misma edición;
>   - `matriculacion.fecha_pago` y `material.fecha_entrega` han pasado a NOT NULL (en la 04 admitían NULL), así que no se puede matricular sin haber pagado ni prever un material sin haberlo entregado;
>   - `linea_oferta.cantidad` sigue siendo INT y **redondea 7,5 a 8 sin avisar**;
>   - `oferta.numero` es UNIQUE solo: una versión 2 en otra fila falla con 1062;
>   - `curso_catalogo.nombre` sigue en 45, y `alumno.email` en 45 caracteres.
> - ⚠️ **El seeder no se puede repetir con datos:** borra y vuelve a insertar, así que en cuanto hay ediciones u ofertas falla por las FK (1451) y lo esconde con `dd($e)`. Se arregla con `upsert`.
> - ⚠️ **Detalles:**
>   - las FK siguen en plural (`propuestas_id`…);
>   - `persona_id_created` sigue siendo INT y sin FK;
>   - el comentario de `propuestas_id` está copiado del de `encargos_id`;
>   - los datos personales del alumno van en claro, cuando el ERP ya cifra los de `personas` (`App\Support\DatosPersonales`, migración `2026_11_25_120000`).
> - ⚠️ **reliese/laravel:** la última versión es la v1.4.0 (2025-03); no declara Laravel 13, pero tampoco lo prohíbe. Sin `base_files`, SOBRESCRIBE los modelos: si se ejecuta sobre toda la base de datos, machaca los 46 modelos del ERP (`Empresa`, `Persona`, `Propuesta`…). Hay que limitarlo a las tablas de formación (`only` en `config/models.php`, o `--table=`). Además añade `doctrine/dbal` al `composer.json` del ERP.
>
> **Si eres Claude:** lee esto entero antes de proponer cambios. Comprueba en "Supuestos pendientes" si alguna duda ya tiene respuesta antes de volver a preguntarla. No repropongas lo que aparece en "Descartado".

---

## 1. Qué es y quién es quién

**plan_consenso** es el **módulo de FORMACIÓN** de una consultora: PHP + Laravel + Blade + MySQL/MariaDB. Cubre:
- el catálogo de cursos y módulos;
- el cálculo de lo que se cobra (cotizaciones in company e inscripciones en convocatorias abiertas);
- la ejecución: ediciones, docentes, alumnos y matrículas.

| Quién | Qué lleva |
|---|---|
| **El usuario** (dueño de este proyecto) | **Toda la formación**. Diseña primero el modelo relacional (SQL) y después las entidades Eloquent |
| **Jorge** (compañero de grupo en formación) | Autor del **modelo de datos de formación** (`Jorge_modelo.sql`, MySQL Workbench). El usuario se adapta a su forma de trabajar |
| **El otro desarrollador** ("él") | El **ERP** (`ERP_consultoria`): presupuestos, facturas, cobros y clientes de **todos** los servicios de la consultoría (auditorías, eventos, catering... y lo que le manda formación) |

Reglas acordadas con el usuario:

1. **Él se adapta al proyecto del usuario.** El usuario solo se adapta si el cambio es fácil para él.
2. **No se toca el código del ERP**: solo se lee. Para probar algo contra él se hace una copia (sección 11).
3. **Se trata como si él fuera el único desarrollador del ERP.** Su `REPARTO_TRABAJO_ERP.md` habla de un equipo de 4 personas: los otros dos no existen ("son fantasmas") y no hay nada que hablar con ellos.
4. **Formación es del usuario.** El ERP tiene tablas y pantallas de formación antiguas, y **las retira él**.
5. **Formación manda líneas detalladas y TODAS con precio**, sin preocuparse de lo que verá el cliente: cómo se presentan es cosa del ERP.

## 2. Ficheros del proyecto

| Fichero | Qué es |
|---|---|
| `modelo_presupuestos.sql` | **Modelo relacional v0.5.** 19 tablas propias, 3 vistas, un esqueleto de `empresas` (la del ERP) y datos de ejemplo. Se carga en un esquema vacío |
| `contrato_servicio_general.php` | **Contrato con el ERP v0.5**, todo en un fichero para leerlo y discutirlo. Es la **fuente**: si cambia el contrato, se cambia aquí |
| `entrega_erp/` | **Paquete para el otro desarrollador**: el contrato partido en un fichero por clase y el **simulador** del módulo de formación. Instrucciones para él en `entrega_erp/LEEME.md` |
| `herramientas/partir_contrato.php` | Genera `entrega_erp/app/Contratos/ServicioGeneral/` desde el contrato. **Ejecútalo cada vez que cambie el contrato** |
| `herramientas/prueba_contrato.php` | Prueba rápida del contrato (sin Laravel ni BD) |
| `herramientas/prueba_simulador.php` | Prueba del simulador contra un ERP falso que cumple y otro que incumple (sin Laravel ni BD) |
| `herramientas/plantillas_desde_bd.php` | Regenera los JSON de ejemplo del simulador desde la BD de prueba |
| `herramientas/verificacion_erp/` | ERP falso y prueba auxiliar para verificar el simulador en una copia del ERP. No se entregan |
| `CONTEXTO.md` | Este documento |
| `CLAUDE.md` | Lo carga Claude Code al abrir el proyecto: reglas básicas y aviso de leer este documento |
| `EXPLICACION.md` | El modelo paso a paso con un ejemplo: Backend, 30 alumnos, 2 grupos, 22.200 € |
| **Modelo vigente** | Las migraciones, el seeder y los modelos de la **PR #155 del ERP** (rama `feature/issue-131-formacion-modelo-migracion`, Jorge, 2026-12-02). Ya no hay copia vigente en este proyecto |
| `herramientas/prueba_migraciones_jorge.sql` | Prueba en MySQL de las migraciones de formación (10 casos). Sigue valiendo para la PR #155: da 10 de 10 |
| `antiguo/` | **Versiones anteriores del modelo de formación**, solo como historial: `Jorge_modelo.sql` (2026-11-19), `Formacion_02.sql` (2026-11-20), `Formacion_03.sql` y `Formacion_04.sql` (2026-11-24), `migraciones_2026-11-26/` (las 18 migraciones y el seeder que sustituye la PR #155) y `herramientas/prueba_formacion_0{2,3,4}.sql`. Lo que se dice de cada una en la cabecera y en el historial sigue siendo cierto; solo ha cambiado la ruta |
| `PETICION_CAMBIOS_JORGE.md` | Petición de cambios mínimos a Jorge (2026-11-19; actualizada el 2026-11-20): 2 arreglos (tildes en `curso.nombre` y `AUTO_INCREMENT`) y 4 cambios para el `Documento` (IVA, unidad, cliente → `empresas`, `ref_erp` + `version`), más los estados iniciales y lo que queda para más adelante |
| `EXPLICACION_2.md` | Explicaciones del 2026-11-19: interfaz frente a eventos, cómo el modelo se convierte en las líneas del `Documento`, tarifa frente a coste más margen, y los cuatro modos de precio que se plantearon en la v0.1 |

## 3. Reglas de negocio (y su porqué)

### Catálogo
- **Dos niveles: curso → módulos.** Un curso agrupa módulos (`curso_modulo`, con orden).
  - La idea inicial era una tabla muchos a muchos curso–curso; se descartó por esta estructura, más simple.
  - Los módulos se venden sueltos: **un módulo suelto es un curso de un solo módulo** (ejemplo: `CUR-PRL`).
- **Recurso** = cualquier cosa que cuesta dinero para impartir un curso, descrita en **genérico**. Responde a tres preguntas:
  - qué es: `tipo` (docencia, espacio, material, servicio) y `nombre`;
  - cómo se cuenta: `unidad_calculo`;
  - cuánto cuesta una unidad: `coste_unitario`.
- **Un recurso es un perfil, no una persona** ("Docente Java senior", no "Ana López"). Es como el escandallo de una cocina: la receta dice "200 g de harina", no qué paquete de la despensa. La persona concreta se asigna en la edición.
- **Receta** = `modulo_recurso` y `curso_recurso`: qué recursos consume cada módulo, o el curso entero, con un `factor` y `horas` opcionales.
  - `facturar_aparte = TRUE`: el recurso no entra en la tarifa. Lleva su propio precio de venta y su IVA (ejemplo: el coffee break).
- **Formato** (`curso_formatos`): cada curso puede tener varios (intensivo, extensivo...). Cada formato tiene:
  - su **ritmo** (`horas_dia`);
  - **su tarifa por alumno** (`precio_alumno`): la tarifa **cambia según el formato**; el extensivo es más caro porque hay más días de conserjería;
  - su **mínimo de alumnos** (`min_alumnos`).

### Tarifa y facturación
- **La tarifa es por alumno y NO depende del cliente.** El usuario avisó de que "puede que se arrepienta". Punto de extensión si cambia: una tabla de tarifas o descuentos por cliente que modifique `precio_alumno` al cotizar. La cotización ya copia el precio, así que no afecta a lo ya cotizado.
- **Se factura lo presupuestado** (no lo realmente consumido).
- **Mínimo in company:** se factura como mínimo `min_alumnos` por grupo: `alumnos_facturables = GREATEST(alumnos, grupos × min_alumnos)`. En una convocatoria abierta, el mínimo decide si se lanza.
- **Grupos:** si hay demasiados alumnos para un grupo, se divide. Grupos sugeridos = `CEIL(alumnos / max_alumnos_grupo)`. **Cada grupo es una edición.**
- **Hay varios tipos de IVA.** Los códigos de ejemplo (`EXENTO_FORM` 0 %, `GENERAL` 21 %, `REDUCIDO` 10 %) son **ilustrativos: hay que confirmarlos con la asesoría**.
  - Lo incluido en la tarifa lleva el IVA del curso (`cursos.tipo_iva_id`).
  - Lo que se cobra aparte lleva el suyo.
- **Facturación por hitos ligados a la ejecución** (por ejemplo, un 70 % al terminar). Formación **avisa**: edición iniciada, finalizada o cancelada. **El ERP decide** cuánto factura en cada hito y cómo lo reparte entre grupos.

### Docentes
- Hay docentes de **plantilla** y **autónomos**.
- **Al cotizar se usa el coste del PERFIL** (el recurso). El coste real del docente asignado se guarda en `edicion_modulos.coste_hora`, para comparar después. Ejemplo: Java con un autónomo a 50 €/h frente a 45 €/h del perfil.
- `docente_recurso` dice qué perfiles cubre cada docente.
- **Las facturas de los autónomos no son asunto de este proyecto.**

### Convocatorias abiertas e inscripciones
- Hay cursos abiertos con **alumnos de distintas empresas y particulares**. Se **inscriben directamente**, sin presupuesto previo.
- Una inscripción la paga una **empresa** o un **particular**. El particular es el propio alumno.
- **La plaza se confirma AL COBRAR.** Hasta entonces queda reservada hasta `reservada_hasta`, para no vender más plazas que el aforo sin bloquearlas para siempre.
  - Una reserva vencida ya no ocupa plaza en `v_edicion_ocupacion`, aunque el proceso programado aún no la haya pasado a `caducada`.
  - **El mínimo de una abierta se mide solo con plazas cobradas.**
- **Particulares:** la primera vez, formación manda sus datos y el ERP les crea una fila en `empresas` con el rol 'particular'. Formación guarda ese id en `alumnos.empresa_id` para las compras siguientes.
- **Matrícula** = alumno con nombre y apellidos en una edición. En una abierta, cuelga de la inscripción que cubre su plaza y solo asiste si esa inscripción está confirmada.

## 4. El cálculo: de un curso a líneas con precio

**Este algoritmo todavía no está programado.** En el SQL solo están las tablas y los datos de ejemplo calculados a mano. Es el corazón de formación (el "motor de precios").

### 4.1 Cantidades (`unidad_calculo`)
`A` = alumnos · `G` = grupos · `f` = factor de la receta · `h` = horas (del módulo o del curso) · `d` = días

| Unidad | Cantidad | Ejemplo |
|---|---|---|
| `hora` | h × G × f | docente, aula por horas |
| `dia` | d × G × f | conserjería, aula por jornada |
| `alumno` | A × f | manual, diploma |
| `alumno_hora` | A × h × f | plataforma e-learning |
| `alumno_dia` | A × d × f | coffee break, comida |
| `grupo` | G × f | licencias, kit de aula ("material por aula") |
| `ud` | f | importe fijo, una vez por cotización |

- **Días de un módulo:** se reparten en proporción a sus horas: `d = ROUND(días_curso × h_módulo / h_curso, 2)`.
- **Días del curso:** `CEIL(horas / horas_dia)` como sugerencia; debe cumplirse `dias × horas_dia ≥ horas`.
- **Cantidades con 2 decimales como mucho**, como en el ERP.

### 4.2 Precio: la tarifa repartida en proporción al coste
1. Tarifa a repartir = `alumnos_reales × precio_alumno`. El hueco hasta el mínimo va aparte (4.3).
2. `k = tarifa a repartir / coste total de los recursos incluidos` (sin los de `facturar_aparte`).
3. Para cada línea: `precio_unitario = ROUND(coste_unitario × k, 4)` e `importe = ROUND(cantidad × precio_unitario, 2)`.
4. **Residuo de redondeo:** si la suma de importes no da la tarifa exacta, la diferencia se aplica a **la línea de menor cantidad**:
   - su importe se corrige;
   - `precio_unitario = ROUND(importe_corregido / cantidad, 4)`.

   Con 4 decimales en el precio, cualquier importe al céntimo es alcanzable si la cantidad es ≤ 100.
5. **Resultado:** todas las líneas llevan el mismo margen, y la suma cuadra al céntimo con la tarifa.

**Ejemplo COT-2026-0001** (Backend intensivo, 15 alumnos, 1 grupo, 120 h en 15 días, 680 €/alumno):
- **Costes incluidos:**

  | Concepto | Cálculo | Coste |
  |---|---|---|
  | Docencia Java | 60 h × 45 | 2.700 |
  | Aula informática (Java) | 60 h × 12 | 720 |
  | Manual Java | 15 × 25 | 375 |
  | Docencia BBDD | 40 h × 40 | 1.600 |
  | Aula informática (SQL) | 40 h × 12 | 480 |
  | Licencia BBDD | 1 × 200 | 200 |
  | Docencia PRL | 20 h × 35 | 700 |
  | Aula estándar | 20 h × 6 | 120 |
  | Manual PRL | 15 × 6 | 90 |
  | Conserjería | 15 días × 30 | 450 |
  | **Total** | | **7.435 €** |

- **Reparto:** k = 10.200 / 7.435 = 1,371890. Por ejemplo, la docencia Java queda a 61,7350 €/h → 3.704,10 €. Aquí el residuo sale 0.
- **Coffee break (aparte):** 225 alumno·día × 4 € = 900 €, con IVA reducido. Coste 562,50 €.
- **Resumen:** venta 11.100 €, coste 7.997,50 €, margen 3.102,50 €. Lo comprueba la vista `v_cotizacion_margen`.

**Ejemplo COT-2026-0002** (PRL in company, 5 alumnos, mínimo 8, 120 €/alumno):
- **Reparto:** se reparten 5 × 120 = 600 € sobre un coste de 850 € (k = 0,705882).
- **Residuo:** los importes suman 600,01. El −0,01 va al manual (cantidad 5, la menor): 21,18 → 21,17, y su precio pasa a 4,2340.
- **Línea de mínimo:** 3 alumnos × 120 € = 360 €.
- **Resumen:** total 960 € = 8 × 120. Coste 850 €, margen 110 €.

### 4.3 Tipos de línea (`lineas.tipo`)
| Tipo | Qué es |
|---|---|
| `recurso` | Recurso incluido en la tarifa; su precio es su parte del reparto |
| `aparte` | Recurso con `facturar_aparte`: su precio de venta y su IVA, fuera del reparto |
| `minimo` | Plazas hasta el mínimo facturable: `(alumnos_facturables − alumnos) × precio_alumno`, en una línea propia |
| `plaza` | Plaza en convocatoria abierta. **Una línea por módulo:** el precio de la plaza se reparte entre los módulos en proporción a su coste, con el mismo algoritmo |

- **Consecuencia conocida del mínimo en línea aparte:** con pocos alumnos, las líneas de recursos quedan **por debajo de su coste** y el margen lo pone la línea de mínimo.
- **Alternativa no elegida** (solo cambia una regla del cálculo): repartir también el mínimo entre los recursos.

### 4.4 Agrupación e identificación
- **`agrupacion`** = un **concepto** de la propuesta del ERP, por niveles separados por `>`:
  - módulos: `Curso X (formato) > Módulo: Y`;
  - recursos del curso: `Curso X (formato)`;
  - lo que se cobra aparte: `Curso X (formato) > Servicios aparte`;
  - abiertas: `Curso X · CODIGO-EDICION`.
- **Regla: un solo IVA por agrupación**, para que el ERP pueda facturar por concepto. Por eso lo que se cobra aparte va en su propia agrupación. `Documento` lo comprueba al construirse.
- **Cada línea viaja con `ref = "{referencia}/{orden}"`** (por ejemplo `COT-2026-0001/3`), para que el ERP pueda citarla en una factura parcial.
- **Las líneas son una COPIA (snapshot):** nunca se recalculan desde el catálogo después de enviadas. Lo mandado queda en `envios.payload`.
- **Costes y márgenes NUNCA salen de formación** (`lineas.coste_unitario` y `coste_total` son internos).

## 5. Estados

| Entidad | Estados | Notas |
|---|---|---|
| `cotizaciones` | `borrador` → `enviada` → `aceptada` / `rechazada`; `anulada` | Ver el detalle de `enviada` y `anulada` debajo |
| `inscripciones` | `pendiente` → `reservada` → `confirmada` / `caducada`; `anulada` | `reservada` al registrar el pedido (con `reservada_hasta`). `confirmada` con `PedidoPagado` (y `pagada_at`). `caducada` por un proceso programado, que además llama a `anular()` |
| `ediciones` | `planificada` → `en_curso` → `finalizada`; `cancelada` | En las cerradas, cada cambio lanza `EdicionIniciada`, `EdicionFinalizada` o `EdicionCancelada`. Si se cancela una abierta, se anulan los pedidos de sus inscripciones |
| `matriculas` | `activa` / `baja` | |

Detalle de las cotizaciones:
- **`enviada`:** `registrarPresupuesto()` devuelve `presupuesto_ref`. Mientras el ERP la tenga en borrador, se pueden mandar versiones nuevas (sube `version`).
- **`anulada`:** también cuando se sustituye. Si el ERP ya mandó el presupuesto al cliente, lanza `PresupuestoBloqueado`. Entonces se anula y se crea una cotización nueva con `sustituye_id`.

Ediciones:
- **Cerrada:** nace al llegar `PresupuestoAceptado`, una por grupo, repartiendo los alumnos (por ejemplo, 23 alumnos en 2 grupos → 12 + 11).
- **Abierta:** se programa en el catálogo.

**Sin decidir:** quién cambia el estado de una edición. Lo más simple es que el coordinador lo haga a mano con un botón; la alternativa es un proceso programado.

## 6. Integración con el ERP

### Decisión: misma aplicación Laravel y misma base de datos, todo síncrono
El usuario pidió "lo más fácil". El módulo entrará en el repositorio del ERP.

- **Órdenes** (formación necesita respuesta): la interfaz `ServicioGeneral`, con `registrarPresupuesto`, `registrarPedido` y `anular`. La implementa el ERP y formación la llama.
- **Hechos** (nadie espera respuesta): eventos de Laravel en los dos sentidos.
  - Formación lanza `EdicionIniciada`, `EdicionFinalizada` y `EdicionCancelada`.
  - El ERP lanza `PresupuestoAceptado`, `PresupuestoRechazado` y `PedidoPagado`.
- **Todo dentro de la transacción de quien llama:** si una parte falla, se deshace todo. Por eso **no hay** bandeja de salida, cola, reintentos ni claves de idempotencia. `envios` es solo un **registro** de lo mandado, para auditar.
- **Precio de esta sencillez:** si el código del ERP falla, el usuario de formación ve el error al pulsar "Enviar". Es lo correcto.
- **Si algún día se separan las aplicaciones,** solo cambia la implementación de la interfaz, que pasaría a ser un cliente HTTP, y los eventos pasarían a ser webhooks.
- **Nunca se escribe en las tablas del otro.** Única excepción: **`empresas`** (el maestro de clientes del ERP). Formación la **lee** y guarda `empresa_id` con clave foránea, pero no escribe.

Cómo será el envío en formación (esquema):
```php
DB::transaction(function () use ($id) {
    $cot = Cotizacion::lockForUpdate()->findOrFail($id);       // evita el doble clic
    $doc = $this->documentos->deCotizacion($cot);               // v_lineas_contrato → Documento
    $ref = $this->servicioGeneral->registrarPresupuesto($doc);  // código del ERP, misma transacción
    $cot->update(['estado' => 'enviada', 'presupuesto_ref' => $ref]);
    Envio::create(['tipo' => 'presupuesto', 'cotizacion_id' => $cot->id,
                   'payload' => json_encode($doc), 'respuesta_ref' => $ref]);
});
// PresupuestoBloqueado → anular() + cotización nueva con sustituye_id (fuera de esa transacción)
```

Lo que harán los listeners de formación (todavía sin programar):
- **`PresupuestoAceptado`:**
  - ignora el evento si `origen` no es 'formacion';
  - comprueba que la versión es la última mandada;
  - crea las ediciones cerradas y pone la cotización en `aceptada`.
- **`PresupuestoRechazado`:** cotización → `rechazada`.
- **`PedidoPagado`:** si la inscripción sigue `reservada`, la pasa a `confirmada` con `pagada_at`. Si ya caducó, no confirma nada: el pedido estaba anulado y el reembolso es cosa del ERP.

### Reglas del contrato que no son obvias
Están todas en `contrato_servicio_general.php`. Las que más se olvidan:
- **Dinero y cantidades como string con decimales fijos, nunca float:**
  - cantidad: hasta 2 decimales;
  - precio: 4 decimales;
  - importes: 2 decimales;
  - porcentaje de IVA: 2 decimales.
- **Cada línea lleva el código de IVA y el porcentaje**, porque el ERP no tiene tabla de IVA.
- **Versiones de un presupuesto:**
  - una versión nueva **devuelve la misma referencia**;
  - un alta repetida (misma referencia, sin `refExterna`) lanza una excepción y no duplica;
  - solo se admiten versiones mientras el presupuesto está en borrador.
- **Referencias del ERP:** como mucho 40 caracteres.
- **Particular nuevo con un NIF que ya existe:** el ERP **reutiliza** la ficha en vez de duplicarla.
- **Excepciones:** formación solo distingue `PresupuestoBloqueado`; cualquier otra deshace la operación.

### Cómo encaja en el ERP y qué tiene que hacer él
| Contrato | Su modelo |
|---|---|
| Documento de presupuesto | `propuestas` + `propuesta_destinatarios` + `propuesta_versiones` (snapshot JSON) |
| Agrupación | `conceptos_propuesta` |
| Línea | `partidas_concepto_propuesta` |
| Cliente | `empresas.id` (particular = fila con rol 'particular') |
| `PresupuestoAceptado` | Su decisión del encargo (`AceptarPropuestaService::decidir`) |
| `anular()` | Estado `cancelada` |
| `PedidoPagado` | Cobros (`cobros`) que cubren la factura |

Su lista de tareas está en la cabecera del contrato:
1. Añadir a `propuestas` el origen y `referencia_origen`, y no dejar editar desde su formulario las que vienen de formación.
2. En sus partidas, añadir `ref_origen` y `porcentaje_iva`, y ampliar `precio_unitario` a DECIMAL(12,4), también en `lineas_factura`.
3. Registrar pedidos ya aceptados (propuesta y encargo de una vez).
4. Dar de alta a los particulares como empresas.
5. Lanzar los eventos, y lanzar `PresupuestoBloqueado` cuando toque.
6. Retirar sus tablas de formación. **Su `cursos` choca de nombre con la de formación.**

Pendiente de acordar con él: su `decidir()` crea un proyecto y un trabajo por concepto al aceptar. ¿Debe hacerlo también con los presupuestos de formación?

## 7. El ERP por dentro (revisado el 2026-11-18)

- **Ruta y tecnología:** `C:\Users\CursoT\proyectos\proyecto_practicas\escuela\ERP_consultoria`, en Git (GitHub `campusedx/ERP_consultoria`). Laravel **13.42**, PHP **^8.3**. Base de datos MariaDB o MySQL: su `.env.example` usa `DB_CONNECTION=mysql`, y su volcado `erp_consultoria.sql` se generó con MariaDB 10.4. Su esquema está en migraciones, y hay un volcado en `erp_consultoria.sql`.
- **Comercial, bastante avanzado:**
  - propuestas con versiones (snapshot JSON), destinatarios con decisión independiente y encargos;
  - solo se editan borradores no enviados;
  - importes con 2 decimales y aritmética entera en céntimos;
  - transacciones con `lockForUpdate`.
- **Facturación, embrionaria:**
  - `facturas`, `lineas_factura` y `cobros` son un mantenimiento genérico (`config/erp.php`);
  - no hay servicio que genere facturas ni IVA (impuestos = 0);
  - `facturas.empresa_id` y `facturas.encargo_id` son obligatorios.
- **Formación antigua, a retirar:** `cursos`, `ediciones_curso`, `inscripciones_edicion`, `participantes_curso`, `sesiones_curso`, `sesion_docente`, `edicion_docente`, `edicion_empresa`, `centros_formacion`, `edicion_centro`, `centro_gestor`, `asistencias_sesion`, `documentos_formacion` y `curso_proyecto`.
  - Tiene cosas que formación aún no tiene: sesiones con calendario, asistencias, centros, documentos y calificaciones. Si se quieren, hay que añadirlas al modelo de formación.
- **Datos que comparte:** `personas` (internos y externos, con `coste_hora`) y `espacios`. Formación **no** las usa de momento: alumnos, docentes y aulas son tablas propias (sección 9).
- **Pruebas:**
  - usan SQLite en memoria; Laravel descubre solo los comandos de `app/Console/Commands` y los listeners de `app/Listeners`;
  - su batería tenía **1 prueba que ya fallaba antes de tocar nada**: `ConsultoriaAbiertaTest` › "dos empresas deciden independientemente...". Las otras 93 pasaban.

### ⚠️ Revisión del 2026-11-23: el ERP retira formación Y la integración (PR #39, `feature/erp-sin-formacion`)

Commit `276a408` de Javier, fusionado en `main` el 2026-11-23 (`01a8cf7`). Documentos: `AUDITORIA_LIMPIEZA.md`, `docs/ALCANCE_ERP_SIN_FORMACION.md` y `docs/INFORME_ENTREGA.md`.
- **Retira todo lo de formación:** rutas, pantallas, modelos y seeders. La migración `2026_11_23_000001_retirar_formacion_del_erp` borra 15 tablas (`cursos`, `ediciones_curso`, `participantes_curso`, `inscripciones_edicion`, `edicion_docente`, `centros_formacion`, `integracion_formacion_documentos`…). Exige `ERP_RETIRAR_FORMACION=CONFIRMO_BORRADO` y es irreversible.
- **También retira la integración:** `app/Contratos/ServicioGeneral/*`, `ServicioGeneralErp`, el simulador, `formacion:simular` y el listener `ComprobarEventosDelErp`. La "trampa ESTRICTO" de la sección 10 ya no aplica, pero **el contrato ya no está en el ERP**. **El 2026-11-24 el usuario decide que la interfaz sigue valiendo:** hay que restaurarla desde `276a408^` (ver cabecera). El simulador ya no hace falta: con formación dentro del ERP, el que manda documentos es el código real.
- Su documentación dice que formación "se mantiene en **otra aplicación**". **Aclarado el 2026-11-23: formación NO será externa, será parte del ERP** (misma app y misma BD, como en la sección 5). Entrará por PR en ese repositorio; el usuario y Jorge llevan formación, y el usuario lleva además facturación del ERP (su plan personal está en `ERP_consultoria/rod_plan/`, excluido de git). Como el contrato ya no está en el ERP, habrá que decidir si se recupera o si formación usa directamente las tablas y servicios del ERP.
- Se conservan `personas`, `usuarios`, `empresas`, los roles y los permisos (incluidos los antiguos de formación), `espacios` y `reservas_espacio`, y los tipos de proyecto de formación.
- **`personas` no distingue docentes de alumnos:**
  - `tipo_vinculacion` es texto libre, por defecto 'interno'; ni validación ni pantalla lo usan;
  - `roles_persona` / `persona_rol` solo tienen roles de plantilla (Empleado, Comercial, Coordinador, Desarrollador, Responsable de proyecto…);
  - el papel en un curso iba en `participantes_curso.rol_persona_id`, que se ha borrado;
  - columnas útiles para docentes: `especialidad`, `coste_hora`, `empresa_empleadora_id`, `fecha_alta`, `fecha_baja`.

### Revisión del 2026-11-20 (copia local de `main`, sin hacer `fetch`)
- **Javier (el desarrollador del ERP) ya ha integrado el contrato:**
  - `app/Contratos/ServicioGeneral/` es idéntico a `entrega_erp`;
  - el simulador, el comando `formacion:simular`, el listener y `ContratoFormacionTest` están copiados;
  - **ha implementado `ServicioGeneralErp`** (`app/Services/Integraciones/`) y lo registra en el `AppServiceProvider`;
  - la migración `2026_11_19_100000_integracion_servicio_general_formacion` crea `integracion_formacion_documentos` (relaciona nuestra referencia con su propuesta o encargo, versión y estado) y añade a `partidas_concepto_propuesta` el `precio_unitario` con 4 decimales, `ref_origen` y `porcentaje_iva`;
  - `AceptarPropuestaService` lanza los eventos.
- **Pero su formación "antigua" NO se ha retirado: ha crecido.**
  - Entre el 17 y el 19 de noviembre añadió centros, docentes por edición, asistencias por sesión y documentos (`2026_11_17_140000`, `2026_11_20_000000`, `2026_11_21_000000`, `2026_11_19_170000`).
  - Choca con el modelo de Jorge: `cursos`/`ediciones_curso` frente a `curso`, `inscripciones_edicion`/`participantes_curso` frente a `matriculacion`, y `edicion_docente` frente a `contrato_docencia`.
  - **Hay que decidir con él y con Jorge qué formación se queda** antes de migrar nada (ver la sección 10).
- **Tablas del ERP que el modelo de Jorge duplica:** `users`/`usuarios` frente a `usuario`, `roles_acceso` frente a `rol_usuario`, `personas` frente a `empleado` y `alumno`, y `empresas` frente a `cliente`.
- **Normas del equipo** (`REPARTO_TRABAJO_ERP.md` §5 y §8):
  - nada de push directo a `main`: rama + Pull Request con al menos un revisor;
  - los cambios en modelos compartidos y migraciones se anuncian antes;
  - el esquema se comparte como migraciones, no como volcados;
  - no se modifican migraciones ya compartidas;
  - cada PR dice qué cambia, cómo probarlo y si requiere migraciones;
  - las tareas se registran con la plantilla de issue de §8 (objetivo, responsable, archivos, criterios de aceptación).

## 8. El simulador para el ERP (`entrega_erp/`)

Es un **doble de prueba** del tipo *driver*: sustituye a quien llama, que aquí es formación. Así él puede trabajar antes de que formación entre en su repositorio. Formación, por su parte, usará un *fake* de `ServicioGeneral` (una implementación falsa que devuelve referencias inventadas).

Contenido del paquete:
- **El contrato partido:** generado, permanente.
- **El núcleo del simulador:** `app/Simulador/Formacion/`, sin dependencias de Laravel salvo `EntornoLaravel`.
- **El comando** `php artisan formacion:simular`, con los escenarios `todo`, `presupuesto`, `minimo`, `pedido`, `anular`, `hitos`, `cancelacion`, `bloqueo` y `registro`, y las opciones `--empresa`, `--ref` y `--deshacer`.
- **El listener `ComprobarEventosDelErp`**, que hace de formación al recibir sus eventos (con `ESTRICTO`, lanza una excepción si algo no cuadra).
- **Las pruebas de contrato** `tests/Feature/ContratoFormacionTest.php`. Él tiene que rellenar 3 métodos: `aceptarEnElErp`, `mandarAlCliente` y `cobrarEntero`.
- **Plantillas JSON:** líneas reales sacadas de los datos de ejemplo del SQL.

Todo lo que inventa empieza por `SIM-`. Se borra entero cuando formación entre en su repositorio; solo se queda el contrato.

**Verificado el 2026-11-18** en una copia de su repositorio (PHP 8.4, SQLite):
- su batería sigue igual con el paquete instalado;
- sin implementación, las 7 pruebas de contrato se saltan;
- con un ERP falso, las 7 pasan, y fallan si el ERP acepta una versión vieja;
- el listener rechaza versiones viejas, fechas mal formadas y referencias desconocidas, deshaciendo la operación del ERP;
- `--deshacer` no deja nada en la base de datos.

## 9. Supuestos pendientes de confirmar y preguntas abiertas

| # | Supuesto o pregunta | Situación |
|---|---|---|
| 1 | La reserva de una plaza dura **3 días** | Supuesto |
| 2 | Cómo se reparte un hito entre grupos lo decide el ERP (lo normal, 1/N) | Supuesto |
| 3 | Un cobro que llega tarde (inscripción ya caducada) **no** confirma la plaza; el reembolso es del ERP | Supuesto |
| 4 | Alumnos, docentes y aulas son tablas propias, sin enlazar con `personas` y `espacios` del ERP | Supuesto (formación es del usuario) |
| 5 | El ERP reutiliza la ficha de un particular por NIF | Añadido al contrato al crear el simulador |
| 6 | Tipos y porcentajes de IVA | Ilustrativos: confirmar con la asesoría |
| 7 | Mínimo en línea propia o repartido entre los recursos | Elegido: línea propia |
| 8 | Tarifa distinta por cliente | No por ahora; el usuario puede cambiar de idea |
| 9 | Quién cambia el estado de las ediciones (a mano o con un proceso programado) | Sin decidir |
| 10 | ¿El ERP crea proyecto y trabajos al aceptar presupuestos de formación? | Acordar con él |
| 11 | No hay tabla de centros: el centro es solo `aulas.ubicacion`. Con varias sedes haría falta `centros` y `aulas.centro_id` | Sin decidir |
| 12 | La conserjería (unidad `dia`) se cuenta por grupo. Si dos grupos coinciden en fechas y en el mismo centro, se cobraría el doble. ¿Los grupos van en paralelo? | Preguntado, sin respuesta |

## 10. Próximos pasos

00. **Alojar el modelo de formación en el ERP (pregunta del 2026-11-20).** El orden es: issue → rama → migraciones → push de la rama → Pull Request. Antes hay que resolver en la issue:
    - qué formación se queda: la de Jorge o la que Javier ha ampliado en el ERP;
    - que el modelo de Jorge use `users`/`usuarios`, `personas` y `empresas` del ERP en vez de sus propias tablas;
    - los nombres de las tablas: el ERP las usa en plural.

    **Plan de PR (2026-11-20): pequeños y frecuentes**, como piden las normas del ERP, no uno al final:
    1. migraciones y modelos;
    2. envío de presupuestos (`Documento` → `registrarPresupuesto`);
    3. listeners de los eventos del ERP;
    4. pantallas.

    Un PR no borra el simulador: solo cambia los ficheros que toca. **⚠️ Trampa:** el listener del simulador (`ComprobarEventosDelErp`, con `ESTRICTO = true`) lanza una excepción con cualquier evento de origen `formacion` cuya referencia no haya mandado el simulador. Eso deshace la aceptación en el ERP. Por eso, **el PR que empiece a mandar documentos reales tiene que retirar ese listener**, o el simulador entero, acordándolo con Javier. `ContratoFormacionTest` usa el simulador: hay que adaptarlo para que pruebe el código real.

    **Pantallas (análisis del 2026-11-20).** Javier YA tiene pantallas de formación en el ERP (`routes/web.php`, prefijo `formacion`, permiso `permiso.operativo:cursos,...`): cursos, ediciones, personas por edición, sesiones y asistencia, centros de formación, documentos y expedientes; y en `routes/logistica.php`, recursos y reservas.
    - **A. Independientes del ERP y sin choque con Javier (empezar por aquí):**
      - catálogo de servicios (`servicio` + `unidad_servicio`);
      - editor de oferta en borrador (cabecera + líneas a mano, subtotales por IVA);
      - vista previa "lo que recibirá el ERP" (la consulta de `herramientas/prueba_formacion_02.sql`);
      - coste y margen de la oferta (`contrato_docencia` + `material` frente a `linea_oferta`), solo interno.
    - **B. Independientes, pero duplican lo de Javier (esperar a la decisión de la issue):** cursos/módulos, alumnos/matrículas, docentes, lugar.
    - **C. No hacer:** login, usuarios y empleados (los pone el ERP); clientes (el maestro es `empresas`; como mucho, rellenar `referencia_externa`). Estados, IVA y unidades van en seeders.
    - **D. Dependen del ERP (PR 2 y 3):** enviar, reenviar o anular la oferta; Aceptado/Rechazado por eventos; pago de matrícula; elegir la empresa del cliente.
    - **Dónde programarlas:** `plan_consenso` no es una aplicación Laravel. Lo recomendado es una rama del repositorio del ERP (su layout, login y permisos), pero sigue la regla de "solo lectura" hasta que el usuario diga que trabaja en su rama. La alternativa es un Laravel provisional en `plan_consenso`.
    - **Siguientes pasos ofrecidos:** el mensaje a Jorge con lo que falta de `Formacion_02.sql` (ver cabecera), el texto de la issue para el ERP y el esbozo del editor de oferta (campos, botones, validaciones).
0. **Con Jorge (2026-11-19):** que aplique `PETICION_CAMBIOS_JORGE.md`. **Hecho casi todo en `Formacion_02.sql` (2026-11-20); la consulta ya está en `herramientas/prueba_formacion_02.sql`. Quedan la longitud de `curso`, el tipo de `referencia_externa` y los estados del curso (ver cabecera).** Después, preparar la consulta que saca de sus tablas todos los campos del `Documento` (el equivalente a `v_lineas_contrato`) y probarla en la base de datos desechable. El "motor de precios" del punto 3 queda aparcado mientras los precios sean a mano.
1. **Entregarle `entrega_erp/`**: copiar `app/` y `tests/` en su repositorio y registrar su implementación (ver su LEEME). Pasarle también `contrato_servicio_general.php`.
2. **Él:** implementar `ServicioGeneral`, hacer los cambios de la sección 6 y rellenar los 3 métodos de las pruebas de contrato.
3. **Formación:**
   - programar el **motor de precios** (sección 4) en PHP, con aritmética entera o bcmath, nunca float;
   - escribir el *fake* de `ServicioGeneral` para sus propias pruebas;
   - programar los listeners y el proceso programado que caduca reservas;
   - después, las entidades Eloquent y las pantallas Blade.
4. **Al entrar en el repositorio del ERP:** convertir `modelo_presupuestos.sql` en **migraciones de Laravel** (una vez que él haya retirado su `cursos`) y borrar el simulador.

## 11. Entorno y cómo se prueba

### Este ordenador (de referencia)
- **Sistema:** Windows 11.
- **Laragon** en `C:\laragon` (desde el 2026-11-20; sustituye a XAMPP y a Herd Lite, que ya no están instalados):
  - **MySQL 8.4.3**, no MariaDB: `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin`. El de Laragon escucha en el 3306 con los datos en `C:\laragon\data`. **Nunca se prueba con los datos de Laragon.**
  - **PHP 8.4.28** en el PATH (también trae 8.3.37), con `pdo_mysql`, `bcmath`, `intl` y `mbstring`, y **composer**. Sirve para el ERP, que pide PHP ^8.3.
  - En Laragon se puede cambiar la versión de MySQL o PHP: si cambia, actualiza las rutas de abajo.
- **Proyecto** en `C:\Users\CursoT\proyectos\plan_consenso`. Es un repositorio Git (rama `main`).
- **Compatibilidad comprobada el 2026-11-20 en MySQL 8.4.3:**
  - `modelo_presupuestos.sql` da los mismos resultados que en MariaDB 10.4: vistas, CHECKs y redondeo de la cantidad a 2 decimales (con la nota 1265).
  - `Jorge_modelo.sql` **sí carga** (en MariaDB fallaba por `VISIBLE`), pero sigue sin admitir tildes en `curso.nombre` y sin `AUTO_INCREMENT` en 4 tablas.
  - `prueba_contrato.php` y `prueba_simulador.php` pasan con el PHP 8.4 de Laragon.

### Base de datos desechable para el SQL
Receta probada en PowerShell 5.1, desde la raíz del proyecto, con el MySQL de Laragon:
```powershell
$my = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin'
# Una vez: crear un directorio de datos vacío (fuera del proyecto). En MySQL es mysqld --initialize-insecure (root sin contraseña)
& "$my\mysqld.exe" --no-defaults --initialize-insecure "--datadir=C:\temp\my84_prueba" --console
# Arrancar en el puerto 3399, en OTRA terminal (no toca el MySQL de Laragon)
& "$my\mysqld.exe" --no-defaults "--datadir=C:\temp\my84_prueba" --port=3399 --mysqlx=OFF "--bind-address=127.0.0.1" --console
# Cargar el modelo en un esquema vacío
& "$my\mysql.exe" -uroot -h 127.0.0.1 -P3399 -e "DROP DATABASE IF EXISTS plan_consenso_demo; CREATE DATABASE plan_consenso_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
& "$my\mysql.exe" -uroot -h 127.0.0.1 -P3399 --default-character-set=utf8mb4 plan_consenso_demo -e "source modelo_presupuestos.sql"
# Parar
& "$my\mysqladmin.exe" -uroot -h 127.0.0.1 -P3399 shutdown
```
- `--mysqlx=OFF` apaga el protocolo X, que usa su propio puerto (33060). Si no, puede chocar con el MySQL de Laragon.
- El directorio de datos antiguo de MariaDB (`C:\temp\mdb_prueba`) no sirve para MySQL: se puede borrar.
- `antiguo/Jorge_modelo.sql` crea su propio esquema (`modelo`), así que se carga sin indicar base de datos: `-e "source antiguo/Jorge_modelo.sql"`.

Tres trampas de PowerShell 5.1 que esta receta ya evita:
- **Argumentos con puntos:** PowerShell parte en dos los argumentos que empiezan por `-` y llevan puntos (`-h127.0.0.1` llega como `-h127`). Por eso va `-h 127.0.0.1`, separado, y los demás entre comillas.
- **Tildes y símbolos:** no cargues el SQL con `Get-Content ... | mysql`, porque estropea las tildes, la ñ, el € y el ×. Con `source` lee el fichero el propio `mysql`.
- **Arrancar dos veces seguidas:** antes de volver a arrancar sobre el mismo directorio, espera a que el servidor anterior termine de cerrarse. Si no, falla con "ibdata1 must be writable".

Qué debe salir:
- **`SELECT * FROM v_cotizacion_margen`:**
  - COT-1: esperada = repartida = 10.200, margen 3.102,50;
  - COT-2: 960 = 960, margen 110.
- **`SELECT * FROM v_edicion_ocupacion`:** en la abierta de PRL, 2 plazas cobradas, 1 reservada y 22 libres.
- **La consulta de "agrupaciones con IVA mezclado"** que hay al final del SQL debe salir vacía.

Las fechas de las reservas de ejemplo son relativas a `NOW()`, para que el ejemplo no envejezca.

### Contrato y simulador (sin base de datos)
```powershell
php herramientas/partir_contrato.php     # tras cualquier cambio en el contrato
php herramientas/prueba_contrato.php
php herramientas/prueba_simulador.php    # debe terminar en "TODO CORRECTO"
php herramientas/plantillas_desde_bd.php # solo si cambian los datos de ejemplo (necesita la BD de arriba)
```

### Verificar el simulador dentro de Laravel, en una copia del ERP
1. Copia su repositorio a una carpeta temporal **sin** `.git`, `node_modules` ni `.env`.
2. En la copia, crea un `.env` a partir de `.env.example` con `DB_CONNECTION=sqlite` y `DB_DATABASE=<ruta absoluta>\database\simulador.sqlite` (crea ese fichero vacío). Después ejecuta `php artisan key:generate` y `php artisan migrate`, con el PHP 8.4 de Laragon. La verificación original, del 2026-11-18, se hizo con Herd Lite, que ya no está instalado.
3. Copia `entrega_erp/app` y `entrega_erp/tests` en la copia. Luego:
   - `herramientas/verificacion_erp/ErpFalso.php` va a `app/Verificacion/`;
   - en el `AppServiceProvider` de la copia: `$this->app->bind(\App\Contratos\ServicioGeneral\ServicioGeneral::class, \App\Verificacion\ErpFalso::class);`;
   - `ContratoFormacionConFalsoTest.php` va a `tests/Feature/`.
4. Crea una empresa en la copia con `php artisan tinker`. Después prueba:
   - `php artisan formacion:simular` y los demás escenarios;
   - `php artisan event:list`;
   - `php artisan test --filter=ContratoFormacion`.

## 12. Historia del modelo (para no repetir discusiones)

| Versión | Qué cambió | Por qué |
|---|---|---|
| v0.1 | Primer modelo: catálogo y, todo en formación, presupuestos (`presupuestos`, `presupuesto_lineas`, `presupuesto_componentes`) y facturas | Primera propuesta |
| v0.2 | Árbol de líneas (con precio + informativas), `facturar_aparte`, días y horas por día, `plazas` muchos a muchos, `docente_recurso`; fuera `modo_precio` | Tarifa única por alumno y "mucho detalle" |
| v0.3 | **Fuera** presupuestos, facturas, clientes, el árbol de líneas y `plazas`. **Dentro** `cotizaciones`, `lineas` (todas con precio), `envios` (bandeja de salida), `curso_formatos`, `inscripciones`, `alumnos` y `matriculas` | Corrección del usuario: presupuestos y facturas son de otro desarrollador, y hay que mandarle todo con precio |
| v0.4 | Integración síncrona en la misma aplicación; `envios` pasa a registro; inscripción con reserva y confirmación al cobrar; avisos de hitos; particulares dados de alta por el ERP | Respuestas del usuario: "lo más fácil", "al cobrar", "sí" a los hitos, "sí" a los particulares |
| v0.5 | Cliente = `empresa_id` con clave foránea a `empresas`; cantidades con 2 decimales; `iva_porcentaje`; un IVA por agrupación; `sustituye_id`; contrato con validaciones y `PresupuestoBloqueado`; simulador para el ERP | Adaptación al ERP real, con los cambios fáciles del lado de formación |
| Jorge (2026-11-19) | El modelo del grupo pasa a ser `Jorge_modelo.sql`, con precios a mano por línea. Se le piden cambios mínimos: IVA, unidad, cliente → `empresas`, `ref_erp` + `version`. La agrupación (con un solo IVA por agrupación) se construye en PHP | Trabajo en grupo: el usuario se adapta al modelo de Jorge. "Precios a mano: lo más simple y encaja con su modelo" |

### Descartado (no volver a proponer sin motivo nuevo)
- **Tabla muchos a muchos curso–curso:** sustituida por curso → módulos.
- **Presupuestos y facturas dentro de formación:** son del ERP.
- **Líneas "informativas" sin precio:** todas las líneas llevan precio.
- **Bandeja de salida, cola, reintentos e idempotencia:** innecesarios con una llamada síncrona en la misma transacción.
- **Escribir directamente en las tablas del ERP:** cualquier cambio suyo rompería formación. Solo se lee `empresas`.
- **Exigir `RuntimeException` al ERP:** basta cualquier excepción. Solo `PresupuestoBloqueado` tiene significado propio.

## 13. Glosario

| Término | Significado |
|---|---|
| Recurso | Perfil genérico de algo que cuesta dinero (docente, aula, material, servicio), con su unidad de cálculo y su coste |
| Receta | Qué recursos consume un módulo o curso, y en qué proporción (`modulo_recurso`, `curso_recurso`) |
| Formato | Forma de impartir un curso (intensivo, extensivo...), con su ritmo, su tarifa y su mínimo |
| Cotización | Cálculo in company para un cliente; el ERP la convierte en presupuesto (propuesta) |
| Inscripción | Compra directa de plazas en una convocatoria abierta; el ERP la convierte en pedido |
| Edición | Un grupo que se imparte. Cerrada = in company; abierta = convocatoria |
| Matrícula | Alumno con nombre y apellidos en una edición |
| Alumnos facturables | `GREATEST(alumnos, grupos × min_alumnos)` |
| Reparto (o prorrateo) | Repartir la tarifa entre los recursos en proporción a su coste |
| Residuo | Céntimo de redondeo que se aplica a la línea de menor cantidad |
| Agrupación | Concepto de la propuesta del ERP ("Curso > Módulo"); un solo IVA |
| Hito | Inicio, fin o cancelación de una edición cerrada, que el ERP usa para facturar |
| Snapshot | Las líneas mandadas son una copia; no se recalculan desde el catálogo |
| Doble de prueba | Pieza falsa que sustituye a una real: *fake* o *stub* sustituye a quien responde; *driver* (el simulador) sustituye a quien llama |

## 14. Cómo le gusta trabajar al usuario

- **Escribe en español.**
- **Primero el modelo relacional (SQL) y después las entidades.**
- **Quiere que se le planteen dudas y alternativas** antes de proponer el SQL, con una recomendación clara.
- **Decide rápido** y a veces responde con una sola palabra por pregunta ("Sí", "Al cobrar"); conviene numerar las preguntas.
- **Prefiere lo simple:** "lo más fácil", "por simplificar".
- **Pide que se prueben las cosas antes de darlas por buenas.** Todo se prueba en instancias desechables, nunca en sus datos de Laragon ni en el repositorio del ERP.
