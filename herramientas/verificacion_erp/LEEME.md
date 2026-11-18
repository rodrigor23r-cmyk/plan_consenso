# Verificar el simulador en una copia del ERP

Estos ficheros **no se entregan**: sirven para probar `entrega_erp/` dentro de un Laravel de
verdad sin tocar el repositorio del ERP. La receta completa está en `CONTEXTO.md`, en el apartado
"Cómo se prueba".

- `ErpFalso.php` → `app/Verificacion/ErpFalso.php` de la copia. Implementa `ServicioGeneral`
  guardando su estado en la caché y escribiendo de verdad en `empresas`. Se registra en el
  `AppServiceProvider` de la copia.
- `ContratoFormacionConFalsoTest.php` → `tests/Feature/` de la copia. Rellena los tres métodos
  que en la entrega quedan para el ERP, para que las 7 pruebas de contrato se ejecuten.
