-- =============================================================================
--  plan_consenso · Módulo de FORMACIÓN · Propuesta de modelo v0.5 (2026-11-18)
--
--  Probado en MariaDB 10.4 (XAMPP), que es también la del ERP. Pensado para MySQL 8.0.16+:
--  usa CHECK, columnas generadas y JSON, y ningún CHECK usa columnas con ON DELETE/UPDATE.
--  Ejecutar en un esquema VACÍO de pruebas (no hay DROP TABLE a propósito):
--     CREATE DATABASE plan_consenso_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--     USE plan_consenso_demo;
--
--  Convenciones Laravel: tablas en plural, PK id BIGINT UNSIGNED, FK <singular>_id,
--  pivotes en singular y orden alfabético (curso_modulo), created_at / updated_at.
--
--  FRONTERA con el ERP (ERP_consultoria): el ERP presupuesta, factura y cobra todos los
--  servicios de la consultoría (auditorías, eventos, catering... y lo que le mande formación).
--  FORMACIÓN es entera de este módulo:
--    1. Mantiene el catálogo: recursos → módulos → cursos → formatos (ritmo + tarifa).
--    2. Calcula: cotización in company o inscripción en abierta → LÍNEAS detalladas,
--       todas con precio (la tarifa se reparte entre los recursos en proporción a su coste).
--    3. MANDA esas líneas al ERP y le avisa de los hitos de ejecución.
--    4. Ejecuta: ediciones, docentes, alumnos, matrículas.
--  El ERP retira sus tablas de formación antiguas (cursos, ediciones_curso,
--  inscripciones_edicion...). OJO: su `cursos` tiene el mismo nombre que la de aquí.
--
--  INTEGRACIÓN (contrato_servicio_general.php): misma aplicación Laravel y misma BD.
--    · Órdenes: formación llama a la interfaz ServicioGeneral (registrarPresupuesto,
--      registrarPedido, anular) DENTRO de su propia transacción.
--    · Hechos: eventos de Laravel en los dos sentidos (PresupuestoAceptado, PedidoPagado,
--      EdicionFinalizada...).
--    · Síncrono: si algo falla se deshace todo, así que no hay cola ni reintentos.
--  Del ERP se guardan sus referencias (presupuesto_ref, pedido_ref) y el cliente como
--  empresa_id: `empresas` es el maestro de clientes del ERP; formación lo lee, nunca lo escribe.
--  Costes y márgenes NUNCA salen de este módulo.
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
--  MAESTROS
-- -----------------------------------------------------------------------------

-- CLIENTES: tabla del ERP. Aquí solo se crea un esqueleto para poder probar este script
-- en una base vacía; en la base del ERP ya existe (con más columnas) y IF NOT EXISTS no la toca.
-- Un particular es una fila más (el ERP le da el rol 'particular').
CREATE TABLE IF NOT EXISTS empresas (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    razon_social  VARCHAR(255) NOT NULL,
    nif           VARCHAR(20)  NULL,
    email         VARCHAR(255) NULL,
    direccion     VARCHAR(255) NULL,
    activo        BOOLEAN NOT NULL DEFAULT TRUE,
    created_at    TIMESTAMP NULL,
    updated_at    TIMESTAMP NULL
) ENGINE=InnoDB;

-- Tipos de IVA de formación. El ERP no tiene tabla de IVA: cada línea viaja con el
-- código Y el porcentaje (copiado en lineas.iva_porcentaje al calcular).
CREATE TABLE tipos_iva (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo      VARCHAR(20)  NOT NULL UNIQUE,         -- 'EXENTO_FORM', 'GENERAL', 'REDUCIDO'
    nombre      VARCHAR(60)  NOT NULL,
    porcentaje  DECIMAL(5,2) NOT NULL,
    created_at  TIMESTAMP NULL,
    updated_at  TIMESTAMP NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
--  CATÁLOGO
-- -----------------------------------------------------------------------------

-- RECURSO = cualquier cosa que se consume para impartir un curso y cuesta dinero,
-- descrita en GENÉRICO. Responde a tres preguntas:
--   ¿qué es?                     tipo, nombre      "Docente Java senior" (docencia)
--   ¿cómo se cuenta?             unidad_calculo    por hora
--   ¿cuánto cuesta una unidad?   coste_unitario    45 €/h
-- Es "Docente Java senior", no "Ana López": la persona es un docente y se asigna en la edición.
--
-- unidad_calculo → cómo se obtiene la CANTIDAD al cotizar.
--   A = alumnos   G = grupos   f = factor (de modulo_recurso / curso_recurso)
--   h = horas (del módulo, o del curso si el recurso cuelga del curso)
--   d = días  (del curso: cotizaciones.dias; del módulo: reparto proporcional
--              d = ROUND(dias_curso × h_módulo / h_curso, 2), para que la suma cuadre)
--   Las cantidades llevan como mucho 2 decimales, como en el ERP.
--
--   'hora'        → h × G × f    docente o aula por horas
--   'dia'         → d × G × f    aula o docente por jornada, conserjería
--   'alumno'      → A × f        manual, seguro, diploma
--   'alumno_hora' → A × h × f    plataforma e-learning por alumno·hora
--   'alumno_dia'  → A × d × f    coffee break, comida
--   'grupo'       → G × f        "material por aula": licencias, kit de aula
--   'ud'          → f            importe fijo, una vez por cotización
CREATE TABLE recursos (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo           VARCHAR(30)  NOT NULL UNIQUE,
    nombre           VARCHAR(150) NOT NULL,
    tipo             ENUM('docencia','espacio','material','servicio') NOT NULL,
    unidad_calculo   ENUM('hora','dia','alumno','alumno_hora','alumno_dia','grupo','ud') NOT NULL,
    coste_unitario   DECIMAL(12,4) NOT NULL DEFAULT 0,   -- coste estándar (el del perfil, en docencia)
    precio_unitario  DECIMAL(12,4) NULL,                 -- PVP, solo si se cobra aparte
    tipo_iva_id      BIGINT UNSIGNED NULL,               -- IVA, solo si se cobra aparte
    activo           BOOLEAN NOT NULL DEFAULT TRUE,
    created_at       TIMESTAMP NULL,
    updated_at       TIMESTAMP NULL,
    deleted_at       TIMESTAMP NULL,
    FOREIGN KEY (tipo_iva_id) REFERENCES tipos_iva (id)
) ENGINE=InnoDB;

CREATE TABLE modulos (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo_catalogo  VARCHAR(30)  NOT NULL UNIQUE,
    nombre           VARCHAR(150) NOT NULL,
    horas            DECIMAL(6,2) NOT NULL,
    max_alumnos      SMALLINT UNSIGNED NULL,
    descripcion      TEXT NULL,
    activo           BOOLEAN NOT NULL DEFAULT TRUE,
    created_at       TIMESTAMP NULL,
    updated_at       TIMESTAMP NULL,
    deleted_at       TIMESTAMP NULL,
    CHECK (horas > 0)
) ENGINE=InnoDB;

-- Producto que se vende. Un módulo suelto = curso de un solo módulo.
-- Horas del curso = SUM(modulos.horas): se calcula, no se guarda.
CREATE TABLE cursos (
    id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo_catalogo    VARCHAR(30)  NOT NULL UNIQUE,
    nombre             VARCHAR(150) NOT NULL,
    modalidad          ENUM('presencial','online','mixta') NOT NULL DEFAULT 'presencial',
    max_alumnos_grupo  SMALLINT UNSIGNED NOT NULL,       -- grupos sugeridos = CEIL(alumnos / max)
    tipo_iva_id        BIGINT UNSIGNED NOT NULL,         -- IVA de lo incluido en la tarifa
    descripcion        TEXT NULL,
    activo             BOOLEAN NOT NULL DEFAULT TRUE,
    created_at         TIMESTAMP NULL,
    updated_at         TIMESTAMP NULL,
    deleted_at         TIMESTAMP NULL,
    CHECK (max_alumnos_grupo > 0),
    FOREIGN KEY (tipo_iva_id) REFERENCES tipos_iva (id)
) ENGINE=InnoDB;

-- Formas de impartir un curso, cada una con su ritmo y SU TARIFA.
-- min_alumnos:  in company → se factura como mínimo esa cantidad por grupo
--               abierta    → por debajo, la convocatoria no se lanza
CREATE TABLE curso_formatos (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curso_id       BIGINT UNSIGNED NOT NULL,
    codigo         VARCHAR(10)  NOT NULL,                -- 'INT', 'EXT'
    nombre         VARCHAR(60)  NOT NULL,                -- 'Intensivo', 'Extensivo'
    horas_dia      DECIMAL(4,2) NOT NULL,
    precio_alumno  DECIMAL(12,4) NOT NULL,               -- LA TARIFA (sin IVA)
    min_alumnos    SMALLINT UNSIGNED NOT NULL,
    activo         BOOLEAN NOT NULL DEFAULT TRUE,
    created_at     TIMESTAMP NULL,
    updated_at     TIMESTAMP NULL,
    UNIQUE (curso_id, codigo),
    CHECK (horas_dia > 0 AND horas_dia <= 12),
    CHECK (min_alumnos > 0),
    FOREIGN KEY (curso_id) REFERENCES cursos (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE curso_modulo (
    curso_id   BIGINT UNSIGNED NOT NULL,
    modulo_id  BIGINT UNSIGNED NOT NULL,
    orden      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (curso_id, modulo_id),
    FOREIGN KEY (curso_id)  REFERENCES cursos (id)  ON DELETE CASCADE,
    FOREIGN KEY (modulo_id) REFERENCES modulos (id)
) ENGINE=InnoDB;

-- RECETA del módulo: qué recursos consume y en qué proporción.
-- facturar_aparte = FALSE → va dentro de la tarifa (recibe su parte del reparto).
-- facturar_aparte = TRUE  → línea propia con recursos.precio_unitario y su IVA.
CREATE TABLE modulo_recurso (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    modulo_id        BIGINT UNSIGNED NOT NULL,
    recurso_id       BIGINT UNSIGNED NOT NULL,
    factor           DECIMAL(8,3) NOT NULL DEFAULT 1,    -- 2 = dos manuales por alumno...
    horas            DECIMAL(6,2) NULL,                  -- solo si se usa menos horas que el módulo
    facturar_aparte  BOOLEAN NOT NULL DEFAULT FALSE,
    UNIQUE (modulo_id, recurso_id),
    FOREIGN KEY (modulo_id)  REFERENCES modulos (id) ON DELETE CASCADE,
    FOREIGN KEY (recurso_id) REFERENCES recursos (id)
) ENGINE=InnoDB;

-- Receta del curso: recursos que no son de ningún módulo (seguro, diploma,
-- conserjería, coffee break...). horas NULL = horas totales del curso.
CREATE TABLE curso_recurso (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curso_id         BIGINT UNSIGNED NOT NULL,
    recurso_id       BIGINT UNSIGNED NOT NULL,
    factor           DECIMAL(8,3) NOT NULL DEFAULT 1,
    horas            DECIMAL(6,2) NULL,
    facturar_aparte  BOOLEAN NOT NULL DEFAULT FALSE,
    UNIQUE (curso_id, recurso_id),
    FOREIGN KEY (curso_id)   REFERENCES cursos (id) ON DELETE CASCADE,
    FOREIGN KEY (recurso_id) REFERENCES recursos (id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
--  COMERCIAL (lo que origina líneas)
-- -----------------------------------------------------------------------------

-- Cotización IN COMPANY: un curso, en un formato, para un cliente y N alumnos.
-- El documento "presupuesto" (una propuesta) lo crea el ERP con nuestras líneas.
--   borrador → enviada    registrarPresupuesto() devuelve presupuesto_ref
--   enviada  → aceptada   evento PresupuestoAceptado: se crean las ediciones (una por grupo)
--   enviada  → rechazada  evento PresupuestoRechazado
-- Si cambia algo después de enviarla:
--   · su propuesta sigue en BORRADOR → se regeneran las líneas, sube `version` y se manda
--     otra vez completa con su presupuesto_ref.
--   · ya la mandó al cliente → el ERP la tiene bloqueada (lanza PresupuestoBloqueado):
--     se anula esta cotización con anular() y se crea otra con sustituye_id = esta.
CREATE TABLE cotizaciones (
    id                     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo                 VARCHAR(20) NOT NULL UNIQUE,      -- 'COT-2026-0001': nuestra referencia
    version                SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    sustituye_id           BIGINT UNSIGNED NULL,             -- cotización anulada a la que reemplaza
    empresa_id             BIGINT UNSIGNED NOT NULL,         -- cliente (tabla del ERP)
    curso_id               BIGINT UNSIGNED NOT NULL,
    curso_formato_id       BIGINT UNSIGNED NOT NULL,
    alumnos                SMALLINT UNSIGNED NOT NULL,
    grupos                 SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    -- copia del catálogo al cotizar (si mañana cambia la tarifa, esta cotización no)
    horas                  DECIMAL(6,2) NOT NULL,
    horas_dia              DECIMAL(4,2) NOT NULL,
    dias                   SMALLINT UNSIGNED NOT NULL,       -- sugerido CEIL(horas / horas_dia)
    precio_alumno          DECIMAL(12,4) NOT NULL,
    min_alumnos            SMALLINT UNSIGNED NOT NULL,       -- por grupo
    alumnos_facturables    SMALLINT UNSIGNED GENERATED ALWAYS AS
                           (GREATEST(alumnos, grupos * min_alumnos)) STORED,
    modalidad              ENUM('presencial','online','mixta') NOT NULL,
    fecha_inicio_prevista  DATE NULL,
    estado                 ENUM('borrador','enviada','aceptada','rechazada','anulada') NOT NULL DEFAULT 'borrador',
    presupuesto_ref        VARCHAR(40) NULL,                 -- referencia que devuelve el ERP
    created_at             TIMESTAMP NULL,
    updated_at             TIMESTAMP NULL,
    CHECK (alumnos > 0),
    CHECK (grupos > 0),
    CHECK (horas_dia > 0 AND horas_dia <= 12),
    CHECK (dias * horas_dia >= horas),
    FOREIGN KEY (sustituye_id)     REFERENCES cotizaciones (id),
    FOREIGN KEY (empresa_id)       REFERENCES empresas (id),
    FOREIGN KEY (curso_id)         REFERENCES cursos (id),
    FOREIGN KEY (curso_formato_id) REFERENCES curso_formatos (id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
--  EJECUCIÓN
-- -----------------------------------------------------------------------------

-- Plantilla (nómina) o autónomo. Al cotizar se usa el coste del PERFIL (recursos);
-- coste_hora es el real, para comparar después.
CREATE TABLE docentes (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo        ENUM('plantilla','autonomo') NOT NULL,
    nombre      VARCHAR(150) NOT NULL,
    nif         VARCHAR(20)  NOT NULL UNIQUE,
    coste_hora  DECIMAL(10,2) NULL,
    email       VARCHAR(150) NULL,
    activo      BOOLEAN NOT NULL DEFAULT TRUE,
    created_at  TIMESTAMP NULL,
    updated_at  TIMESTAMP NULL
) ENGINE=InnoDB;

-- Qué perfiles (recursos de tipo 'docencia') puede cubrir cada docente.
CREATE TABLE docente_recurso (
    docente_id  BIGINT UNSIGNED NOT NULL,
    recurso_id  BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (docente_id, recurso_id),
    FOREIGN KEY (docente_id) REFERENCES docentes (id) ON DELETE CASCADE,
    FOREIGN KEY (recurso_id) REFERENCES recursos (id)
) ENGINE=InnoDB;

CREATE TABLE aulas (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    capacidad   SMALLINT UNSIGNED NOT NULL,
    recurso_id  BIGINT UNSIGNED NULL,                 -- tipo de espacio (recursos.tipo = 'espacio')
    ubicacion   VARCHAR(150) NULL,
    activo      BOOLEAN NOT NULL DEFAULT TRUE,
    created_at  TIMESTAMP NULL,
    updated_at  TIMESTAMP NULL,
    FOREIGN KEY (recurso_id) REFERENCES recursos (id)
) ENGINE=InnoDB;

-- 1 edición = 1 grupo que se imparte.
--   'cerrada' = in company: nace al aceptarse una cotización (una por grupo).
--               Sus cambios de estado son HITOS DE FACTURACIÓN: al pasar a en_curso,
--               finalizada o cancelada se lanza EdicionIniciada / EdicionFinalizada /
--               EdicionCancelada (grupo n de N) y el ERP factura lo que toque.
--   'abierta' = convocatoria programada: se venden plazas por inscripción directa.
--               Si se cancela, se anulan los pedidos de sus inscripciones con anular().
CREATE TABLE ediciones (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo            VARCHAR(40) NOT NULL UNIQUE,       -- 'CUR-BACK-2027-01'
    curso_id          BIGINT UNSIGNED NOT NULL,
    curso_formato_id  BIGINT UNSIGNED NOT NULL,
    tipo              ENUM('cerrada','abierta') NOT NULL,
    cotizacion_id     BIGINT UNSIGNED NULL,              -- cerrada: de qué cotización nace
    grupo             SMALLINT UNSIGNED NULL,            -- cerrada: 1..cotizaciones.grupos
    plazas            SMALLINT UNSIGNED NOT NULL,        -- cerrada: alumnos contratados · abierta: aforo
    precio_alumno     DECIMAL(12,4) NULL,                -- abierta: precio de la plaza (copia del formato)
    horas_dia         DECIMAL(4,2) NOT NULL,
    dias              SMALLINT UNSIGNED NOT NULL,
    horario           VARCHAR(100) NULL,                 -- 'L-V 9:00-14:00'
    fecha_inicio      DATE NULL,
    fecha_fin         DATE NULL,
    estado            ENUM('planificada','en_curso','finalizada','cancelada') NOT NULL DEFAULT 'planificada',
    created_at        TIMESTAMP NULL,
    updated_at        TIMESTAMP NULL,
    UNIQUE (cotizacion_id, grupo),
    CHECK (tipo = 'cerrada' OR precio_alumno IS NOT NULL),
    CHECK (horas_dia > 0 AND horas_dia <= 12),
    CHECK (fecha_inicio IS NULL OR fecha_fin IS NULL OR fecha_fin >= fecha_inicio),
    FOREIGN KEY (curso_id)         REFERENCES cursos (id),
    FOREIGN KEY (curso_formato_id) REFERENCES curso_formatos (id),
    FOREIGN KEY (cotizacion_id)    REFERENCES cotizaciones (id)
) ENGINE=InnoDB;

-- La persona y el aula concretas, por módulo.
CREATE TABLE edicion_modulos (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    edicion_id    BIGINT UNSIGNED NOT NULL,
    modulo_id     BIGINT UNSIGNED NOT NULL,
    orden         SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    horas         DECIMAL(6,2) NOT NULL,
    docente_id    BIGINT UNSIGNED NULL,
    coste_hora    DECIMAL(10,2) NULL,                 -- copia de docentes.coste_hora al asignar
    aula_id       BIGINT UNSIGNED NULL,
    fecha_inicio  DATE NULL,
    fecha_fin     DATE NULL,
    created_at    TIMESTAMP NULL,
    updated_at    TIMESTAMP NULL,
    UNIQUE (edicion_id, modulo_id),
    FOREIGN KEY (edicion_id) REFERENCES ediciones (id) ON DELETE CASCADE,
    FOREIGN KEY (modulo_id)  REFERENCES modulos (id),
    FOREIGN KEY (docente_id) REFERENCES docentes (id),
    FOREIGN KEY (aula_id)    REFERENCES aulas (id)
) ENGINE=InnoDB;

-- Personas que asisten. Un particular es además quien paga: la primera vez sus datos
-- viajan en el pedido, el ERP le da de alta en `empresas` (rol 'particular') y devuelve
-- su id, que se guarda en empresa_id para las compras siguientes.
CREATE TABLE alumnos (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(100) NOT NULL,
    apellidos    VARCHAR(150) NOT NULL,
    nif          VARCHAR(20)  NOT NULL UNIQUE,
    email        VARCHAR(150) NULL,
    telefono     VARCHAR(30)  NULL,
    direccion    VARCHAR(255) NULL,                  -- necesaria si paga como particular
    empresa_id   BIGINT UNSIGNED NULL,               -- su ficha de cliente como particular, si ya tiene
    created_at   TIMESTAMP NULL,
    updated_at   TIMESTAMP NULL,
    FOREIGN KEY (empresa_id) REFERENCES empresas (id)
) ENGINE=InnoDB;

-- Compra directa de plazas en una convocatoria ABIERTA (sin presupuesto previo).
-- Paga una empresa (empresa_id) o un particular (alumno_id: el propio alumno).
-- La plaza se CONFIRMA AL COBRAR. Hasta entonces queda reservada hasta `reservada_hasta`,
-- para no vender más plazas que el aforo sin bloquearlas para siempre.
--   pendiente  → aún no se ha mandado; las líneas se pueden recalcular
--   reservada  → registrarPedido() devolvió pedido_ref (y empresa_id, si era un particular nuevo)
--   confirmada → evento PedidoPagado: cobrada entera
--   caducada   → venció la reserva sin cobro: un proceso programado la marca y llama a anular()
--   anulada    → baja del cliente o convocatoria cancelada (anular() si ya se había mandado)
CREATE TABLE inscripciones (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo           VARCHAR(20) NOT NULL UNIQUE,       -- 'INS-2026-0001'
    edicion_id       BIGINT UNSIGNED NOT NULL,
    pagador          ENUM('empresa','particular') NOT NULL,
    empresa_id       BIGINT UNSIGNED NULL,              -- quien paga · empresa: desde el principio · particular: al mandarla
    alumno_id        BIGINT UNSIGNED NULL,              -- particular (regla en la app: obligatorio)
    plazas           SMALLINT UNSIGNED NOT NULL,
    precio_alumno    DECIMAL(12,4) NOT NULL,            -- copia del precio de la edición
    estado           ENUM('pendiente','reservada','confirmada','caducada','anulada') NOT NULL DEFAULT 'pendiente',
    pedido_ref       VARCHAR(40) NULL,                  -- referencia del pedido en el ERP
    reservada_hasta  DATETIME NULL,
    pagada_at        DATETIME NULL,
    created_at       TIMESTAMP NULL,
    updated_at       TIMESTAMP NULL,
    CHECK (plazas > 0),
    CHECK (pagador = 'particular' OR empresa_id IS NOT NULL),
    -- una vez mandada, toda inscripción tiene su pedido y su cliente en el ERP
    CHECK (estado IN ('pendiente','anulada') OR (pedido_ref IS NOT NULL AND empresa_id IS NOT NULL)),
    CHECK (estado <> 'reservada'  OR reservada_hasta IS NOT NULL),
    CHECK (estado <> 'confirmada' OR pagada_at IS NOT NULL),
    FOREIGN KEY (edicion_id) REFERENCES ediciones (id),
    FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    FOREIGN KEY (alumno_id)  REFERENCES alumnos (id)
) ENGINE=InnoDB;

-- Alumno con nombre y apellidos en una edición.
--   cerrada → inscripcion_id NULL (las plazas las paga la cotización)
--   abierta → inscripcion_id = la compra que cubre su plaza (asiste si está confirmada)
CREATE TABLE matriculas (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    edicion_id      BIGINT UNSIGNED NOT NULL,
    alumno_id       BIGINT UNSIGNED NOT NULL,
    inscripcion_id  BIGINT UNSIGNED NULL,
    estado          ENUM('activa','baja') NOT NULL DEFAULT 'activa',
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL,
    UNIQUE (edicion_id, alumno_id),
    FOREIGN KEY (edicion_id)     REFERENCES ediciones (id),
    FOREIGN KEY (alumno_id)      REFERENCES alumnos (id),
    FOREIGN KEY (inscripcion_id) REFERENCES inscripciones (id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
--  LÍNEAS Y ENVÍOS (el contrato con el ERP)
-- -----------------------------------------------------------------------------

-- Líneas calculadas de una cotización o de una inscripción (una de las dos: regla en la app).
-- Todas con precio. Tipos:
--   'recurso' → un recurso incluido; su precio es su parte de la tarifa (reparto por coste)
--   'aparte'  → recurso que se cobra aparte, con su PVP y su IVA
--   'minimo'  → plazas hasta el mínimo facturable (in company)
--   'plaza'   → plaza en convocatoria abierta (una línea por módulo)
-- Se regeneran mientras la cotización no está aceptada; lo ya enviado queda en envios.payload.
--
-- AGRUPACIÓN = un concepto de la propuesta del ERP ('Curso X > Módulo Y'); sus líneas son
-- las partidas. Regla: TODAS las líneas de una agrupación llevan el MISMO IVA, para que el
-- ERP pueda facturar por concepto. Por eso las líneas 'aparte' van en su propia
-- agrupación ('Curso X > Servicios aparte'). El contrato (Documento) lo comprueba al enviar.
CREATE TABLE lineas (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cotizacion_id    BIGINT UNSIGNED NULL,
    inscripcion_id   BIGINT UNSIGNED NULL,
    orden            SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    tipo             ENUM('recurso','aparte','minimo','plaza') NOT NULL,
    agrupacion       VARCHAR(255) NULL,     -- 'Curso X > Módulo Y' → concepto de la propuesta del ERP
    concepto         VARCHAR(255) NOT NULL,
    unidad           ENUM('hora','dia','alumno','alumno_hora','alumno_dia','grupo','ud','plaza') NOT NULL,
    cantidad         DECIMAL(12,2) NOT NULL,                -- 2 decimales, como en el ERP
    precio_unitario  DECIMAL(12,4) NOT NULL,
    importe          DECIMAL(12,2) GENERATED ALWAYS AS (ROUND(cantidad * precio_unitario, 2)) STORED,
    iva_codigo       VARCHAR(20)   NOT NULL,
    iva_porcentaje   DECIMAL(5,2)  NOT NULL,                -- copia de tipos_iva.porcentaje: viaja con la línea
    -- INTERNO: nunca se envía
    coste_unitario   DECIMAL(12,4) NULL,
    coste_total      DECIMAL(12,2) GENERATED ALWAYS AS (ROUND(cantidad * coste_unitario, 2)) STORED,
    modulo_id        BIGINT UNSIGNED NULL,
    recurso_id       BIGINT UNSIGNED NULL,
    created_at       TIMESTAMP NULL,
    updated_at       TIMESTAMP NULL,
    CHECK (cantidad > 0),
    FOREIGN KEY (cotizacion_id)  REFERENCES cotizaciones (id)  ON DELETE CASCADE,
    FOREIGN KEY (inscripcion_id) REFERENCES inscripciones (id) ON DELETE CASCADE,
    FOREIGN KEY (iva_codigo)     REFERENCES tipos_iva (codigo),
    FOREIGN KEY (modulo_id)      REFERENCES modulos (id),
    FOREIGN KEY (recurso_id)     REFERENCES recursos (id)
) ENGINE=InnoDB;

-- REGISTRO de todo lo que se ha mandado al ERP, tal cual: sirve para
-- auditar y depurar ("¿qué versión le mandé?"). Se escribe en la misma transacción que
-- la llamada. No tiene estado ni reintentos: la llamada es síncrona y, si falla, no queda nada.
--   'presupuesto' → registrarPresupuesto(): cotización in company (alta o nueva versión)
--   'pedido'      → registrarPedido(): inscripción en una abierta
--   'anulacion'   → anular(): cotización o pedido ya mandado
--   'aviso'       → evento de hito de una edición cerrada
-- Solo created_at: un registro no se modifica (en el modelo Eloquent, const UPDATED_AT = null).
CREATE TABLE envios (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo            ENUM('presupuesto','pedido','anulacion','aviso') NOT NULL,
    cotizacion_id   BIGINT UNSIGNED NULL,
    inscripcion_id  BIGINT UNSIGNED NULL,
    edicion_id      BIGINT UNSIGNED NULL,
    payload         JSON NOT NULL,                     -- el Documento o el evento, en JSON
    respuesta_ref   VARCHAR(40) NULL,                  -- lo que devolvió: 'PRE-…', 'PED-…'
    created_at      TIMESTAMP NULL,
    FOREIGN KEY (cotizacion_id)  REFERENCES cotizaciones (id),
    FOREIGN KEY (inscripcion_id) REFERENCES inscripciones (id),
    FOREIGN KEY (edicion_id)     REFERENCES ediciones (id)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
--  VISTAS
-- -----------------------------------------------------------------------------

-- LO QUE SALE: exactamente los campos que se mandan al ERP. Sin costes.
CREATE VIEW v_lineas_contrato AS
SELECT COALESCE(c.codigo, i.codigo)                                   AS referencia,
       CASE WHEN c.id IS NOT NULL THEN 'presupuesto' ELSE 'pedido' END AS tipo_envio,
       l.orden,
       l.tipo,
       l.agrupacion,
       l.concepto,
       l.unidad,
       l.cantidad,
       l.precio_unitario,
       l.importe,
       l.iva_codigo,
       l.iva_porcentaje
FROM lineas l
LEFT JOIN cotizaciones  c ON c.id = l.cotizacion_id
LEFT JOIN inscripciones i ON i.id = l.inscripcion_id;

-- Margen de cada cotización y comprobación del reparto:
-- tarifa_repartida (líneas 'recurso' + 'minimo') debe ser igual a tarifa_esperada.
CREATE VIEW v_cotizacion_margen AS
SELECT c.id                                                             AS cotizacion_id,
       c.codigo,
       f.nombre                                                         AS formato,
       c.alumnos,
       c.alumnos_facturables,
       c.grupos,
       c.dias,
       ROUND(c.alumnos_facturables * c.precio_alumno, 2)                AS tarifa_esperada,
       COALESCE(SUM(CASE WHEN l.tipo IN ('recurso','minimo') THEN l.importe END), 0) AS tarifa_repartida,
       COALESCE(SUM(CASE WHEN l.tipo = 'aparte' THEN l.importe END), 0) AS venta_aparte,
       COALESCE(SUM(l.importe), 0)                                      AS venta,
       COALESCE(SUM(l.coste_total), 0)                                  AS coste,
       COALESCE(SUM(l.importe), 0) - COALESCE(SUM(l.coste_total), 0)    AS margen
FROM cotizaciones c
JOIN curso_formatos f ON f.id = c.curso_formato_id
LEFT JOIN lineas l ON l.cotizacion_id = c.id
GROUP BY c.id, c.codigo, f.nombre, c.alumnos, c.alumnos_facturables, c.grupos, c.dias, c.precio_alumno;

-- Ocupación de cada edición. En las abiertas:
--   confirmadas = cobradas · reservadas = sin cobrar y con la reserva en vigor.
-- Una reserva vencida ya no ocupa plaza aunque el proceso programado aún no la haya
-- marcado como caducada. El mínimo se mide solo con plazas cobradas.
CREATE VIEW v_edicion_ocupacion AS
SELECT e.id                                                         AS edicion_id,
       e.codigo,
       e.tipo,
       cu.nombre                                                    AS curso,
       f.nombre                                                     AS formato,
       e.plazas,
       f.min_alumnos,
       CASE WHEN e.tipo = 'cerrada' THEN e.plazas ELSE COALESCE(i.confirmadas, 0) END AS plazas_confirmadas,
       COALESCE(i.reservadas, 0)                                    AS plazas_reservadas,
       CAST(e.plazas AS SIGNED)
         - (CASE WHEN e.tipo = 'cerrada' THEN e.plazas ELSE COALESCE(i.confirmadas, 0) END)
         - COALESCE(i.reservadas, 0)                                AS plazas_libres,
       (CASE WHEN e.tipo = 'cerrada' THEN e.plazas ELSE COALESCE(i.confirmadas, 0) END) >= f.min_alumnos
                                                                    AS alcanza_minimo
FROM ediciones e
JOIN cursos cu ON cu.id = e.curso_id
JOIN curso_formatos f ON f.id = e.curso_formato_id
LEFT JOIN (
    SELECT edicion_id,
           SUM(CASE WHEN estado = 'confirmada' THEN plazas ELSE 0 END)                           AS confirmadas,
           SUM(CASE WHEN estado = 'reservada' AND reservada_hasta > NOW() THEN plazas ELSE 0 END) AS reservadas
    FROM inscripciones
    GROUP BY edicion_id
) i ON i.edicion_id = e.id;

-- =============================================================================
--  DATOS DE EJEMPLO (los tipos de IVA son ilustrativos: confirmadlos con la asesoría)
--    COT-2026-0001  Backend in company, intensivo, 15 alumnos      (aceptada)
--    COT-2026-0002  PRL in company, 5 alumnos (mínimo 8)           (enviada)
--    INS-2026-0001  1 plaza en la PRL abierta, particular nuevo    (reservada, sin cobrar)
--    INS-2026-0002  2 plazas en la PRL abierta, paga una empresa   (confirmada: cobrada)
--    INS-2026-0003  4 plazas en la PRL abierta, otra empresa       (reserva vencida, aún sin marcar)
-- =============================================================================

INSERT INTO tipos_iva (id, codigo, nombre, porcentaje) VALUES
 (1, 'EXENTO_FORM', 'Exento formación', 0.00),
 (2, 'GENERAL',     'General',         21.00),
 (3, 'REDUCIDO',    'Reducido',        10.00);

INSERT INTO recursos (id, codigo, nombre, tipo, unidad_calculo, coste_unitario, precio_unitario, tipo_iva_id) VALUES
 ( 1, 'DOC-JAVA',   'Docente Java senior',               'docencia', 'hora',       45.00, NULL, NULL),
 ( 2, 'DOC-BBDD',   'Docente bases de datos',            'docencia', 'hora',       40.00, NULL, NULL),
 ( 3, 'DOC-PRL',    'Técnico superior PRL',              'docencia', 'hora',       35.00, NULL, NULL),
 ( 4, 'ESP-INF',    'Aula informática (15 puestos)',     'espacio',  'hora',       12.00, NULL, NULL),
 ( 5, 'ESP-STD',    'Aula estándar',                     'espacio',  'hora',        6.00, NULL, NULL),
 ( 6, 'MAT-JAVA',   'Manual Java',                       'material', 'alumno',     25.00, NULL, NULL),
 ( 7, 'MAT-LIC',    'Licencia servidor BBDD',            'material', 'grupo',     200.00, NULL, NULL),
 ( 8, 'MAT-PRL',    'Manual PRL',                        'material', 'alumno',      6.00, NULL, NULL),
 ( 9, 'SRV-CENTRO', 'Apertura y conserjería del centro', 'servicio', 'dia',        30.00, NULL, NULL),
 (10, 'SRV-COFFEE', 'Coffee break',                      'servicio', 'alumno_dia',  2.50, 4.00,    3);

INSERT INTO modulos (id, codigo_catalogo, nombre, horas) VALUES
 (1, 'MOD-JAVA', 'Programación en Java',            60),
 (2, 'MOD-SQL',  'Bases de datos SQL',              40),
 (3, 'MOD-PRL',  'Prevención de riesgos laborales', 20);

INSERT INTO cursos (id, codigo_catalogo, nombre, max_alumnos_grupo, tipo_iva_id) VALUES
 (1, 'CUR-BACK', 'Desarrollo Backend',                     15, 1),
 (2, 'CUR-PRL',  'Prevención de riesgos laborales (20 h)', 25, 1);   -- módulo suelto

-- El extensivo es más caro: más días de conserjería para el mismo número de horas.
INSERT INTO curso_formatos (id, curso_id, codigo, nombre, horas_dia, precio_alumno, min_alumnos) VALUES
 (1, 1, 'INT', 'Intensivo', 8, 680.00, 11),
 (2, 1, 'EXT', 'Extensivo', 4, 720.00, 12),
 (3, 2, 'EST', 'Estándar',  4, 120.00,  8);

INSERT INTO curso_modulo (curso_id, modulo_id, orden) VALUES
 (1, 1, 1), (1, 2, 2), (1, 3, 3),
 (2, 3, 1);

INSERT INTO modulo_recurso (modulo_id, recurso_id) VALUES
 (1, 1), (1, 4), (1, 6),      -- Java: docente, aula informática, manual
 (2, 2), (2, 4), (2, 7),      -- SQL:  docente, aula informática, licencia por grupo
 (3, 3), (3, 5), (3, 8);      -- PRL:  técnico, aula estándar, manual

INSERT INTO curso_recurso (curso_id, recurso_id, facturar_aparte) VALUES
 (1,  9, FALSE),              -- conserjería: dentro de la tarifa
 (1, 10, TRUE);               -- coffee break: aparte, con su PVP e IVA 10 %

INSERT INTO docentes (id, tipo, nombre, nif, coste_hora) VALUES
 (1, 'plantilla', 'Docente Demo Plantilla', 'X0000000T', 32.00),
 (2, 'autonomo',  'Docente Demo Autónomo',  'X0000001R', 50.00);

INSERT INTO docente_recurso (docente_id, recurso_id) VALUES
 (1, 3), (2, 1);

-- ---- Clientes: en la base del ERP ya existen; aquí solo para probar --------------
INSERT INTO empresas (id, razon_social, nif, email, direccion) VALUES
 (1, 'Cliente Demo Uno SL',    'B00000001', 'uno@example.com',    NULL),
 (2, 'Cliente Demo Dos SL',    'B00000002', 'dos@example.com',    NULL),
 (3, 'Cliente Demo Tres SL',   'B00000003', 'tres@example.com',   NULL),
 (4, 'Cliente Demo Cuatro SL', 'B00000004', 'cuatro@example.com', NULL),
 (5, 'Lucía Demo Particular',  'X0000002W', 'lucia@example.com',  'C/ Ejemplo 1, 28000 Madrid');
                               -- particular: la dio de alta el ERP al registrar INS-2026-0001

-- ---- Cotizaciones in company -------------------------------------------------
INSERT INTO cotizaciones (id, codigo, version, empresa_id, curso_id, curso_formato_id, alumnos, grupos,
                          horas, horas_dia, dias, precio_alumno, min_alumnos, modalidad, estado, presupuesto_ref) VALUES
 (1, 'COT-2026-0001', 1, 1, 1, 1, 15, 1, 120, 8, 15, 680.00, 11, 'presencial', 'aceptada', 'PRE-2026-0457'),
 (2, 'COT-2026-0002', 1, 2, 2, 3,  5, 1,  20, 4,  5, 120.00,  8, 'presencial', 'enviada',  'PRE-2026-0458');

-- COT-2026-0001: tarifa 15 × 680 = 10.200 € repartida entre recursos con coste 7.435 €
--   k = 10.200 / 7.435 = 1,371890  →  precio_unitario = ROUND(coste_unitario × k, 4)
--   Suma de importes = 10.200,00 (aquí el residuo de redondeo sale 0).
--   El coffee break (aparte, IVA reducido) va en su propia agrupación: una agrupación, un IVA.
INSERT INTO lineas (cotizacion_id, orden, tipo, agrupacion, concepto, unidad, cantidad,
                    precio_unitario, iva_codigo, iva_porcentaje, coste_unitario, modulo_id, recurso_id) VALUES
 (1,  1, 'recurso', 'Curso Desarrollo Backend (intensivo) > Módulo: Programación en Java',
         'Docencia: docente Java senior',     'hora',        60,  61.7350, 'EXENTO_FORM',  0.00,  45.00,    1,  1),
 (1,  2, 'recurso', 'Curso Desarrollo Backend (intensivo) > Módulo: Programación en Java',
         'Aula informática (15 puestos)',     'hora',        60,  16.4627, 'EXENTO_FORM',  0.00,  12.00,    1,  4),
 (1,  3, 'recurso', 'Curso Desarrollo Backend (intensivo) > Módulo: Programación en Java',
         'Manual Java',                       'alumno',      15,  34.2972, 'EXENTO_FORM',  0.00,  25.00,    1,  6),
 (1,  4, 'recurso', 'Curso Desarrollo Backend (intensivo) > Módulo: Bases de datos SQL',
         'Docencia: docente bases de datos',  'hora',        40,  54.8756, 'EXENTO_FORM',  0.00,  40.00,    2,  2),
 (1,  5, 'recurso', 'Curso Desarrollo Backend (intensivo) > Módulo: Bases de datos SQL',
         'Aula informática (15 puestos)',     'hora',        40,  16.4627, 'EXENTO_FORM',  0.00,  12.00,    2,  4),
 (1,  6, 'recurso', 'Curso Desarrollo Backend (intensivo) > Módulo: Bases de datos SQL',
         'Licencia servidor BBDD',            'grupo',        1, 274.3779, 'EXENTO_FORM',  0.00, 200.00,    2,  7),
 (1,  7, 'recurso', 'Curso Desarrollo Backend (intensivo) > Módulo: Prevención de riesgos laborales',
         'Docencia: técnico superior PRL',    'hora',        20,  48.0161, 'EXENTO_FORM',  0.00,  35.00,    3,  3),
 (1,  8, 'recurso', 'Curso Desarrollo Backend (intensivo) > Módulo: Prevención de riesgos laborales',
         'Aula estándar',                     'hora',        20,   8.2313, 'EXENTO_FORM',  0.00,   6.00,    3,  5),
 (1,  9, 'recurso', 'Curso Desarrollo Backend (intensivo) > Módulo: Prevención de riesgos laborales',
         'Manual PRL',                        'alumno',      15,   8.2313, 'EXENTO_FORM',  0.00,   6.00,    3,  8),
 (1, 10, 'recurso', 'Curso Desarrollo Backend (intensivo)',
         'Apertura y conserjería del centro', 'dia',         15,  41.1567, 'EXENTO_FORM',  0.00,  30.00, NULL,  9),
 (1, 11, 'aparte',  'Curso Desarrollo Backend (intensivo) > Servicios aparte',
         'Coffee break (15 alumnos × 15 días)', 'alumno_dia', 225,  4.0000, 'REDUCIDO',   10.00,   2.50, NULL, 10);

-- COT-2026-0002: 5 alumnos con mínimo 8 → se reparten 5 × 120 = 600 € y van 3 plazas aparte.
--   k = 600 / 850. Los importes suman 600,01 → el residuo (−0,01) va a la línea de
--   menor cantidad (Manual PRL: 21,18 → 21,17; precio = 21,17 / 5 = 4,2340).
INSERT INTO lineas (cotizacion_id, orden, tipo, agrupacion, concepto, unidad, cantidad,
                    precio_unitario, iva_codigo, iva_porcentaje, coste_unitario, modulo_id, recurso_id) VALUES
 (2, 1, 'recurso', 'Curso Prevención de riesgos laborales (20 h) > Módulo: Prevención de riesgos laborales',
        'Docencia: técnico superior PRL', 'hora',   20,  24.7059, 'EXENTO_FORM', 0.00, 35.00,    3, 3),
 (2, 2, 'recurso', 'Curso Prevención de riesgos laborales (20 h) > Módulo: Prevención de riesgos laborales',
        'Aula estándar',                  'hora',   20,   4.2353, 'EXENTO_FORM', 0.00,  6.00,    3, 5),
 (2, 3, 'recurso', 'Curso Prevención de riesgos laborales (20 h) > Módulo: Prevención de riesgos laborales',
        'Manual PRL',                     'alumno',  5,   4.2340, 'EXENTO_FORM', 0.00,  6.00,    3, 8),
 (2, 4, 'minimo',  'Curso Prevención de riesgos laborales (20 h)',
        'Plazas hasta el mínimo de grupo (8 alumnos)', 'alumno', 3, 120.0000, 'EXENTO_FORM', 0.00, NULL, NULL, NULL);

-- ---- Ediciones -----------------------------------------------------------------
-- Convocatoria abierta de PRL (programada en el catálogo) y la edición cerrada que
-- nace al aceptarse COT-2026-0001.
INSERT INTO ediciones (id, codigo, curso_id, curso_formato_id, tipo, cotizacion_id, grupo, plazas,
                       precio_alumno, horas_dia, dias, horario, fecha_inicio, fecha_fin) VALUES
 (1, 'CUR-PRL-2027-03',  2, 3, 'abierta', NULL, NULL, 25, 120.00, 4,  5,
     'L-V 9:00-13:00', '2027-03-08', '2027-03-12'),
 (2, 'CUR-BACK-2027-01', 1, 1, 'cerrada',    1,    1, 15,   NULL, 8, 15,
     'L-V 9:00-14:00 y 15:00-18:00', '2027-01-11', '2027-01-29');

INSERT INTO edicion_modulos (edicion_id, modulo_id, orden, horas, docente_id, coste_hora) VALUES
 (1, 3, 1, 20,    1, 32.00),
 (2, 1, 1, 60,    2, 50.00),  -- Java con el autónomo: 50 €/h reales frente a 45 €/h del perfil
 (2, 2, 2, 40, NULL, NULL),
 (2, 3, 3, 20, NULL, NULL);

-- ---- Inscripciones directas en la abierta ---------------------------------------
-- Lucía ya tiene ficha: empresa 5, que le creó el ERP al registrar su primer pedido.
INSERT INTO alumnos (id, nombre, apellidos, nif, email, direccion, empresa_id) VALUES
 (1, 'Lucía', 'Demo Particular', 'X0000002W', 'lucia@example.com', 'C/ Ejemplo 1, 28000 Madrid', 5),
 (2, 'Mario', 'Demo Empresa',    'X0000003A', 'mario@example.com', NULL, NULL),
 (3, 'Sara',  'Demo Empresa',    'X0000004G', 'sara@example.com',  NULL, NULL);

-- Fechas relativas a NOW() para que el ejemplo no envejezca (reserva de 3 días).
INSERT INTO inscripciones (id, codigo, edicion_id, pagador, empresa_id, alumno_id, plazas, precio_alumno,
                           estado, pedido_ref, reservada_hasta, pagada_at) VALUES
 (1, 'INS-2026-0001', 1, 'particular', 5,    1,    1, 120.00, 'reservada',  'PED-2026-0101',
     NOW() + INTERVAL 3 DAY, NULL),
 (2, 'INS-2026-0002', 1, 'empresa',    3,    NULL, 2, 120.00, 'confirmada', 'PED-2026-0100',
     NOW() + INTERVAL 1 DAY, NOW() - INTERVAL 2 HOUR),
 (3, 'INS-2026-0003', 1, 'empresa',    4,    NULL, 4, 120.00, 'reservada',  'PED-2026-0102',
     NOW() - INTERVAL 1 DAY, NULL);   -- vencida: ya no ocupa plaza; el proceso la pasará a 'caducada'

INSERT INTO matriculas (edicion_id, alumno_id, inscripcion_id) VALUES
 (1, 1, 1), (1, 2, 2), (1, 3, 2);

-- Una línea 'plaza' por módulo (aquí el curso tiene un solo módulo).
INSERT INTO lineas (inscripcion_id, orden, tipo, agrupacion, concepto, unidad, cantidad,
                    precio_unitario, iva_codigo, iva_porcentaje, coste_unitario, modulo_id, recurso_id) VALUES
 (1, 1, 'plaza', 'Curso Prevención de riesgos laborales (20 h) · CUR-PRL-2027-03',
        'Plaza: Módulo Prevención de riesgos laborales (20 h)', 'plaza', 1, 120.0000, 'EXENTO_FORM', 0.00, NULL, 3, NULL),
 (2, 1, 'plaza', 'Curso Prevención de riesgos laborales (20 h) · CUR-PRL-2027-03',
        'Plaza: Módulo Prevención de riesgos laborales (20 h)', 'plaza', 2, 120.0000, 'EXENTO_FORM', 0.00, NULL, 3, NULL),
 (3, 1, 'plaza', 'Curso Prevención de riesgos laborales (20 h) · CUR-PRL-2027-03',
        'Plaza: Módulo Prevención de riesgos laborales (20 h)', 'plaza', 4, 120.0000, 'EXENTO_FORM', 0.00, NULL, 3, NULL);

-- ---- Registro de envíos: json_encode() del Documento, tal como salió ---------------
-- Generados desde v_lineas_contrato con contrato_servicio_general.php (pasan sus comprobaciones).
INSERT INTO envios (tipo, cotizacion_id, inscripcion_id, edicion_id, payload, respuesta_ref, created_at) VALUES
 ('presupuesto', 1, NULL, NULL,
  '{"referencia":"COT-2026-0001","version":1,"cliente":{"empresaId":1,"nombre":null,"nif":null,"email":null,"direccion":null},"lineas":[{"ref":"COT-2026-0001/1","agrupacion":["Curso Desarrollo Backend (intensivo)","Módulo: Programación en Java"],"concepto":"Docencia: docente Java senior","unidad":"hora","cantidad":"60.00","precioUnitario":"61.7350","importe":"3704.10","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/2","agrupacion":["Curso Desarrollo Backend (intensivo)","Módulo: Programación en Java"],"concepto":"Aula informática (15 puestos)","unidad":"hora","cantidad":"60.00","precioUnitario":"16.4627","importe":"987.76","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/3","agrupacion":["Curso Desarrollo Backend (intensivo)","Módulo: Programación en Java"],"concepto":"Manual Java","unidad":"alumno","cantidad":"15.00","precioUnitario":"34.2972","importe":"514.46","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/4","agrupacion":["Curso Desarrollo Backend (intensivo)","Módulo: Bases de datos SQL"],"concepto":"Docencia: docente bases de datos","unidad":"hora","cantidad":"40.00","precioUnitario":"54.8756","importe":"2195.02","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/5","agrupacion":["Curso Desarrollo Backend (intensivo)","Módulo: Bases de datos SQL"],"concepto":"Aula informática (15 puestos)","unidad":"hora","cantidad":"40.00","precioUnitario":"16.4627","importe":"658.51","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/6","agrupacion":["Curso Desarrollo Backend (intensivo)","Módulo: Bases de datos SQL"],"concepto":"Licencia servidor BBDD","unidad":"grupo","cantidad":"1.00","precioUnitario":"274.3779","importe":"274.38","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/7","agrupacion":["Curso Desarrollo Backend (intensivo)","Módulo: Prevención de riesgos laborales"],"concepto":"Docencia: técnico superior PRL","unidad":"hora","cantidad":"20.00","precioUnitario":"48.0161","importe":"960.32","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/8","agrupacion":["Curso Desarrollo Backend (intensivo)","Módulo: Prevención de riesgos laborales"],"concepto":"Aula estándar","unidad":"hora","cantidad":"20.00","precioUnitario":"8.2313","importe":"164.63","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/9","agrupacion":["Curso Desarrollo Backend (intensivo)","Módulo: Prevención de riesgos laborales"],"concepto":"Manual PRL","unidad":"alumno","cantidad":"15.00","precioUnitario":"8.2313","importe":"123.47","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/10","agrupacion":["Curso Desarrollo Backend (intensivo)"],"concepto":"Apertura y conserjería del centro","unidad":"dia","cantidad":"15.00","precioUnitario":"41.1567","importe":"617.35","iva":"EXENTO_FORM","porcentajeIva":"0.00"},{"ref":"COT-2026-0001/11","agrupacion":["Curso Desarrollo Backend (intensivo)","Servicios aparte"],"concepto":"Coffee break (15 alumnos × 15 días)","unidad":"alumno_dia","cantidad":"225.00","precioUnitario":"4.0000","importe":"900.00","iva":"REDUCIDO","porcentajeIva":"10.00"}],"totalBase":"11100.00","refExterna":null,"origen":"formacion"}',
  'PRE-2026-0457', '2026-11-18 10:15:00'),
 ('pedido', NULL, 1, NULL,
  '{"referencia":"INS-2026-0001","version":1,"cliente":{"empresaId":null,"nombre":"Lucía Demo Particular","nif":"X0000002W","email":"lucia@example.com","direccion":"C/ Ejemplo 1, 28000 Madrid"},"lineas":[{"ref":"INS-2026-0001/1","agrupacion":["Curso Prevención de riesgos laborales (20 h) · CUR-PRL-2027-03"],"concepto":"Plaza: Módulo Prevención de riesgos laborales (20 h)","unidad":"plaza","cantidad":"1.00","precioUnitario":"120.0000","importe":"120.00","iva":"EXENTO_FORM","porcentajeIva":"0.00"}],"totalBase":"120.00","refExterna":null,"origen":"formacion"}',
  'PED-2026-0101', NOW());

-- Comprobaciones:
--   SELECT * FROM v_cotizacion_margen;  -- COT-1: esperada = repartida = 10.200 · aparte 900 · coste 7.997,50 · margen 3.102,50
--                                       -- COT-2: esperada = repartida = 960 (8 × 120) · coste 850 · margen 110
--   SELECT * FROM v_lineas_contrato;    -- lo que sale, sin costes
--   SELECT * FROM v_edicion_ocupacion;  -- PRL abierta: 2 cobradas + 1 reservada → 22 libres (la reserva
--                                       -- vencida de INS-3 ya no cuenta) · mínimo 8 → aún no se lanza
--   -- Ninguna agrupación mezcla IVA (tiene que salir vacío):
--   SELECT COALESCE(cotizacion_id, inscripcion_id) AS documento, agrupacion, COUNT(DISTINCT iva_codigo) AS ivas
--   FROM lineas GROUP BY cotizacion_id, inscripcion_id, agrupacion HAVING ivas > 1;
