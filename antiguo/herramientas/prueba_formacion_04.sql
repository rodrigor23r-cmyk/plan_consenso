-- Prueba de Formacion_04.sql (2026-11-24). Cargar después del modelo, en la base desechable (puerto 3399).
-- Error esperado: 1406 (curso_catalogo.nombre sigue en VARCHAR(45)).
-- Lo que NO da error y debería: la matrícula duplicada (mismo alumno, misma edición).
USE modelo;

-- Filas mínimas en las tablas "externas" (en el ERP ya existirían)
INSERT INTO usuarios () VALUES ();
INSERT INTO personas () VALUES ();

-- Catálogo y edición (sin indicar id)
INSERT INTO curso_catalogo (nombre, descripcion, horas) VALUES ('Prevención de riesgos laborales', 'Curso básico de PRL', 20);
INSERT INTO curso_edicion (curso_catalogo_id, estado_curso_id, nombre, descripcion, fecha_inicio, fecha_fin, dias, lugar, horas, alumnos)
  VALUES (1, 1, 'Prevención de riesgos laborales', 'Grupo diciembre', '2026-12-01', '2026-12-03', 3, 'Aula Madrid', 20, 15);

-- Oferta en BORRADOR, SIN encargo (antes fallaba: encargos_id era NOT NULL)
SELECT 'oferta sin encargo' AS prueba;
INSERT INTO oferta (proveedor_id, cliente_id, usuarios_id, encargos_id, estado_oferta_id, numero, descripcion, fecha_alta, anticipo_pago, version)
  VALUES (1, 2, 1, NULL, 1, 15, 'PRL para Cliente Demo Uno', NOW(), 0, 1);

-- ¿Dónde se guarda la referencia que devuelve registrarPresupuesto ('PRE-2026-0457')?
SELECT 'columna ref_erp' AS prueba, COUNT(*) AS existe
  FROM information_schema.columns
 WHERE table_schema = 'modelo' AND table_name = 'oferta' AND column_name = 'ref_erp';

-- Servicios y líneas SIN indicar id (antes ERROR 1364)
SELECT 'servicio y lineas sin id' AS prueba;
INSERT INTO servicio (unidad_servicio_id, nombre, `descripción`, propio) VALUES
  (1, 'Docencia PRL', 'formación', 1),
  (1, 'Aula', 'formación', 1),
  (3, 'Manual PRL', 'formación', 1),
  (4, 'Coffee break', 'catering', 0);

INSERT INTO linea_oferta (curso_edicion_id, servicio_id, oferta_id, tipo_iva_id, cantidad, detalle, precio_unitario, vigente) VALUES
  (1, 1, 1, 4, 20, 'Docencia PRL', 50.00, 1),
  (1, 2, 1, 4, 20, 'Aula', 9.00, 1),
  (1, 3, 1, 4, 15, 'Manual PRL', 8.00, 1),
  (1, 4, 1, 2, 45, 'Coffee break', 4.00, 1),
  (1, 4, 1, 2, 99, 'Línea antigua (no vigente)', 1.00, 0);

-- La consulta que alimenta el Documento (sin ref_erp: ya no existe)
SELECT
  o.numero, o.version, o.encargos_id,
  o.cliente_id                                           AS empresa_id,
  CASE WHEN l.tipo_iva_id = FIRST_VALUE(l.tipo_iva_id) OVER (
            PARTITION BY l.oferta_id, l.curso_edicion_id
            ORDER BY l.cantidad * l.precio_unitario DESC, l.id)
       THEN ce.nombre
       ELSE CONCAT(ce.nombre, ' > Servicios aparte (IVA ', t.porcentaje_iva, ' %)')
  END                                                    AS agrupacion,
  l.detalle                                              AS concepto,
  u.nombre                                               AS unidad,
  CAST(l.cantidad AS DECIMAL(12,2))                      AS cantidad,
  CAST(l.precio_unitario AS DECIMAL(12,4))               AS precio,
  l.cantidad * l.precio_unitario                         AS importe,
  UPPER(t.nombre)                                        AS iva_codigo,
  CAST(t.porcentaje_iva AS DECIMAL(5,2))                 AS iva_porcentaje
FROM oferta o
JOIN linea_oferta l     ON l.oferta_id = o.id AND l.vigente = 1
JOIN curso_edicion ce   ON ce.id = l.curso_edicion_id
JOIN servicio s         ON s.id = l.servicio_id
JOIN unidad_servicio u  ON u.id = s.unidad_servicio_id
JOIN tipo_iva t         ON t.id = l.tipo_iva_id
WHERE o.id = 1
ORDER BY l.id;

SELECT SUM(cantidad * precio_unitario) AS total FROM linea_oferta WHERE oferta_id = 1 AND vigente = 1;

-- Matrículas
INSERT INTO curso_catalogo (nombre, descripcion, horas) VALUES ('Primeros auxilios', 'Básico', 10);
INSERT INTO curso_edicion (curso_catalogo_id, estado_curso_id, nombre, descripcion, fecha_inicio, fecha_fin, dias, lugar, horas, alumnos)
  VALUES (2, 1, 'Primeros auxilios', 'Grupo enero', '2027-01-10', '2027-01-11', 2, 'Aula Madrid', 10, 15);
INSERT INTO alumno (empresas_id, nombre, apellidos, direccion) VALUES (2, 'Ana', 'Pérez', 'C/ Mayor 1');
INSERT INTO matriculacion (alumno_id, curso_edicion_id, estado_matricula_id, fecha_matricula) VALUES (1, 1, 1, NOW());

SELECT 'mismo alumno, OTRA edicion (debe entrar)' AS prueba;
INSERT INTO matriculacion (alumno_id, curso_edicion_id, estado_matricula_id, fecha_matricula) VALUES (1, 2, 1, NOW());

SELECT 'mismo alumno, MISMA edicion (deberia dar 1062)' AS prueba;
INSERT INTO matriculacion (alumno_id, curso_edicion_id, estado_matricula_id, fecha_matricula) VALUES (1, 1, 1, NOW());
SELECT alumno_id, curso_edicion_id, COUNT(*) AS matriculas FROM matriculacion GROUP BY alumno_id, curso_edicion_id;

-- Alumno particular (sin empresa): el comentario dice que puede no pertenecer a ninguna
SELECT 'alumno sin empresa' AS prueba;
INSERT INTO alumno (empresas_id, nombre, apellidos, direccion) VALUES (NULL, 'Luis', 'Gómez', 'C/ Sol 2');

-- Nombre de catálogo largo (> 45)
SELECT 'nombre de catalogo largo' AS prueba;
INSERT INTO curso_catalogo (nombre, descripcion, horas)
  VALUES ('Prevención de riesgos laborales en trabajos en altura y espacios confinados', 'Avanzado', 30);
