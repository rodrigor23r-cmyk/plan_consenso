-- Prueba de Formacion_02.sql con el presupuesto de ejemplo de PETICION_CAMBIOS_JORGE.md
USE modelo;

-- Datos mínimos para poder crear una oferta
INSERT INTO cliente (nombre, direccion, referencia_externa) VALUES ('Cliente Demo Uno SL', 'C/ Mayor 1', '7');
INSERT INTO empleado (perfil_empleado_id, razon_social, nombre, cif_nif, correo_electronico, telefono, direccion, codigo_postal, localidad, provincia)
  VALUES (1, 'Comercial Demo', 'Comercial Demo', '00000000T', 'comercial@demo.test', '600000000', 'C/ Mayor 1', '28001', 'Madrid', 'Madrid');
INSERT INTO usuario (rol_usuario_id, empleado_id, nombre, correo_electronico, fecha_verificacion_correo, contrasena)
  VALUES (2, 1, 'comercial', 'comercial@demo.test', NOW(), 'x');

-- A1: curso con tildes (sin indicar id)
INSERT INTO curso (estado_curso_id, nombre, descripcion, fecha_inicio, fecha_fin, horas, dias, alumnos, lugar)
  VALUES (1, 'Prevención de riesgos laborales', 'Curso básico de PRL', '2026-12-01', '2026-12-03', 20, 3, 15, 'Aula Madrid');

-- B2: servicios con su unidad
INSERT INTO servicio (unidad_servicio_id, nombre, tipo, propio) VALUES
  (1, 'Docencia PRL', 'formación', 1),
  (1, 'Aula', 'formación', 1),
  (3, 'Manual PRL', 'formación', 1),
  (4, 'Coffee break', 'catering', 0);

-- A2 + B4: oferta sin indicar id, con versión
INSERT INTO oferta (usuario_id, cliente_id, estado_oferta_id, numero, descripcion, fecha_alta, anticipo_pago, version)
  VALUES (1, 1, 1, 15, 'PRL para Cliente Demo Uno', NOW(), 0, 1);

-- B1: líneas con su IVA (4 = exento, 2 = reducido)
INSERT INTO linea_oferta (servicio_id, oferta_id, curso_id, tipo_iva_id, cantidad, detalle, precio_unitario, vigente) VALUES
  (1, 1, 1, 4, 20, 'Docencia PRL', 50.00, 1),
  (2, 1, 1, 4, 20, 'Aula', 9.00, 1),
  (3, 1, 1, 4, 15, 'Manual PRL', 8.00, 1),
  (4, 1, 1, 2, 45, 'Coffee break', 4.00, 1),
  (4, 1, 1, 2, 99, 'Línea antigua (no vigente)', 1.00, 0);

-- La consulta que alimenta el Documento.
-- Agrupación: el IVA "principal" de cada curso es el de su línea de mayor importe;
-- las líneas con otro IVA van a "Curso > Servicios aparte (IVA x %)".
SELECT
  o.numero, o.version, o.ref_erp,
  c.referencia_externa                                   AS empresa_id,
  CASE WHEN l.tipo_iva_id = FIRST_VALUE(l.tipo_iva_id) OVER (
            PARTITION BY l.oferta_id, l.curso_id
            ORDER BY l.cantidad * l.precio_unitario DESC, l.id)
       THEN cu.nombre
       ELSE CONCAT(cu.nombre, ' > Servicios aparte (IVA ', t.porcentaje_iva, ' %)')
  END                                                    AS agrupacion,
  l.detalle                                              AS concepto,
  u.nombre                                               AS unidad,
  CAST(l.cantidad AS DECIMAL(12,2))                      AS cantidad,
  CAST(l.precio_unitario AS DECIMAL(12,4))               AS precio,
  l.cantidad * l.precio_unitario                         AS importe,
  UPPER(t.nombre)                                        AS iva_codigo,
  CAST(t.porcentaje_iva AS DECIMAL(5,2))                 AS iva_porcentaje
FROM oferta o
JOIN cliente c          ON c.id = o.cliente_id
JOIN linea_oferta l     ON l.oferta_id = o.id AND l.vigente = 1
JOIN curso cu           ON cu.id = l.curso_id
JOIN servicio s         ON s.id = l.servicio_id
JOIN unidad_servicio u  ON u.id = s.unidad_servicio_id
JOIN tipo_iva t         ON t.id = l.tipo_iva_id
WHERE o.id = 1
ORDER BY l.id;

SELECT SUM(cantidad * precio_unitario) AS total FROM linea_oferta WHERE oferta_id = 1 AND vigente = 1;

-- A1 (longitud): un nombre de curso real de 49 caracteres. Se espera ERROR 1406 si sigue en 45.
INSERT INTO curso (estado_curso_id, nombre, descripcion, fecha_inicio, fecha_fin, horas, dias, alumnos, lugar)
  VALUES (1, 'Desarrollo de aplicaciones backend con Java y SQL', 'x', '2027-01-10', '2027-03-10', 300, 50, 16, 'Aula Madrid');
