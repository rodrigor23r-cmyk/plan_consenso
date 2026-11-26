-- Prueba de las migraciones de Jorge (2026-11-26) sobre una copia del ERP. Base desechable, puerto 3399.
-- Filas mínimas del ERP
INSERT INTO empresas (id, razon_social) VALUES (1, 'Consultora'), (2, 'Cliente Demo Uno');
INSERT INTO personas (id, nombre) VALUES (1, 'Ana Docente');
INSERT INTO usuarios (id, persona_id, email, password) VALUES (1, 1, 'prueba@example.test', 'x');
INSERT INTO propuestas (id, empresa_id, numero, titulo) VALUES (1, 2, 'PRE-PRUEBA-1', 'Formación PRL');

INSERT INTO curso_catalogo (familia_profesional_id, nivel_curso_id, nombre, descripcion, horas)
  VALUES (21, 0, 'Prevención de riesgos laborales', 'Curso básico de PRL', 20);
INSERT INTO curso_edicion (curso_catalogo_id, estado_curso_id, nombre, descripcion, fecha_inicio, fecha_fin, dias, lugar, horas, alumnos)
  VALUES (1, 1, 'Prevención de riesgos laborales', 'Grupo diciembre', '2026-12-01', '2026-12-03', 3, 'Aula Madrid', 20, 15);

SELECT '1. oferta en borrador: sin propuesta ni encargo' AS prueba;
INSERT INTO oferta (proveedor_id, cliente_id, usuarios_id, propuestas_id, encargos_id, estado_oferta_id, numero, descripcion, fecha_alta, anticipo_pago, version)
  VALUES (1, 2, 1, NULL, NULL, 1, 15, 'PRL para Cliente Demo Uno', NOW(), 0, 1);

SELECT '2. al enviar: se guarda la propuesta del ERP' AS prueba;
UPDATE oferta SET propuestas_id = 1, estado_oferta_id = 2 WHERE id = 1;

SELECT '3. version 2 como fila nueva con el mismo numero (falla si numero es UNIQUE)' AS prueba;
INSERT INTO oferta (proveedor_id, cliente_id, usuarios_id, propuestas_id, encargos_id, estado_oferta_id, numero, descripcion, fecha_alta, anticipo_pago, version)
  VALUES (1, 2, 1, 1, NULL, 1, 15, 'PRL para Cliente Demo Uno (v2)', NOW(), 0, 2);

INSERT INTO servicio (unidad_servicio_id, nombre, descripcion, propio) VALUES
  (1, 'Docencia PRL', 'formación', 1), (1, 'Aula', 'formación', 1),
  (3, 'Manual PRL', 'formación', 1), (4, 'Coffee break', 'catering', 0);
INSERT INTO linea_oferta (curso_edicion_id, servicio_id, oferta_id, tipo_iva_id, cantidad, detalle, precio_unitario, vigente) VALUES
  (1, 1, 1, 4, 20, 'Docencia PRL', 50.00, 1), (1, 2, 1, 4, 20, 'Aula', 9.00, 1),
  (1, 3, 1, 4, 15, 'Manual PRL', 8.00, 1), (1, 4, 1, 2, 45, 'Coffee break', 4.00, 1);
SELECT '4. total del ejemplo' AS prueba, SUM(cantidad * precio_unitario) AS total FROM linea_oferta WHERE oferta_id = 1 AND vigente = 1;

SELECT '5. linea con 7,5 horas' AS prueba;
INSERT INTO linea_oferta (curso_edicion_id, servicio_id, oferta_id, tipo_iva_id, cantidad, detalle, precio_unitario, vigente)
  VALUES (1, 1, 1, 4, 7.5, 'Tutoría', 50.00, 0);
SELECT cantidad FROM linea_oferta WHERE detalle = 'Tutoría';

INSERT INTO alumno (empresas_id, nombre, apellidos, direccion, nif, email) VALUES
  (2, 'Ana', 'Pérez', 'C/ Mayor 1', '00000000T', 'ana@example.test'),
  (NULL, 'Luis', 'Gómez', 'C/ Sol 2', '11111111H', 'luis@example.test');

SELECT '6. matricula recien hecha, todavia sin pagar' AS prueba;
INSERT INTO matriculacion (alumno_id, curso_edicion_id, estado_matricula_id, fecha_matricula) VALUES (1, 1, 0, NOW());

SELECT '7. la misma alumna DOS veces en la misma edicion (deberia fallar)' AS prueba;
INSERT INTO matriculacion (alumno_id, curso_edicion_id, estado_matricula_id, fecha_matricula, fecha_pago) VALUES (1, 1, 0, NOW(), NOW());
INSERT INTO matriculacion (alumno_id, curso_edicion_id, estado_matricula_id, fecha_matricula, fecha_pago) VALUES (1, 1, 0, NOW(), NOW());
SELECT alumno_id, curso_edicion_id, COUNT(*) AS matriculas FROM matriculacion GROUP BY alumno_id, curso_edicion_id;

SELECT '8. material previsto, aun sin entregar' AS prueba;
INSERT INTO material (curso_edicion_id, descripcion, cantidad, coste) VALUES (1, 'Manual PRL', 15, 3.50);

SELECT '9. nombre de catalogo largo' AS prueba;
INSERT INTO curso_catalogo (familia_profesional_id, nivel_curso_id, nombre, descripcion, horas)
  VALUES (21, 0, 'Prevención de riesgos laborales en trabajos en altura y espacios confinados', 'Avanzado', 30);

SELECT '10. email de 50 caracteres' AS prueba;
INSERT INTO alumno (nombre, apellidos, direccion, nif, email)
  VALUES ('Eva', 'Ruiz', 'C/ Luna 3', '22222222J', 'eva.ruiz.martinez@formacion-empresa-ejemplo.test');
