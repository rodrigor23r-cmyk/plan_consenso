# plan_consenso: módulo de FORMACIÓN de una consultora

Proyecto PHP + Laravel + Blade + MySQL. Entorno local: **Laragon** (MySQL 8.4.3, PHP 8.4); XAMPP ya no se usa. El usuario escribe en español y diseña primero el modelo relacional (SQL) y después las entidades.

**Antes de cambiar el modelo, el contrato o el simulador, o de proponer algo de diseño, lee `CONTEXTO.md`.** Contiene:
- las reglas de negocio y su porqué;
- el algoritmo de cálculo;
- la integración con el ERP;
- los supuestos pendientes;
- lo DESCARTADO, que no hay que volver a proponer.

## Reglas que nunca se olvidan

- **El modelo de datos del grupo es el de Jorge,** con precios a mano por línea. Desde el 2026-12-02 vive en el ERP: migraciones, seeder y modelos de la PR #155 (rama `feature/issue-131-formacion-modelo-migracion`). Las versiones anteriores (`Jorge_modelo.sql`, `Formacion_02/03/04.sql` y las migraciones del 2026-11-26) están en `antiguo/`, solo como historial. El usuario se adapta a él. A Jorge solo se le piden cambios mínimos (`PETICION_CAMBIOS_JORGE.md`); el resto se mejora al integrar el módulo en el ERP. `modelo_presupuestos.sql` queda como referencia.

- **Formación es del usuario.** El ERP (`C:\Users\CursoT\proyectos\proyecto_practicas\escuela\ERP_consultoria`) es de otro desarrollador. Ese ERP presupuesta, factura y cobra.
- **El repositorio del ERP NO se toca: solo se lee.** Para probar algo contra él, se usa una copia temporal.
- **Él se adapta a formación.** Formación solo se adapta si el cambio es fácil.
- **Formación manda líneas detalladas y TODAS con precio.** Nunca salen costes ni márgenes.
- **Las pruebas se hacen en una base de datos desechable** (el MySQL de Laragon arrancado aparte en el puerto 3399), **nunca con los datos de Laragon**. La receta está en `CONTEXTO.md`, sección 11.
- **Si cambia `contrato_servicio_general.php`,** ejecuta `php herramientas/partir_contrato.php` y `php herramientas/prueba_simulador.php`. Los ficheros de `entrega_erp/app/Contratos/` son generados: no se editan a mano.
- **Dinero:** nunca float. En el contrato viaja como texto con decimales fijos; en la base de datos, como DECIMAL.
- **Si se toma una decisión importante,** se actualiza `CONTEXTO.md`.
