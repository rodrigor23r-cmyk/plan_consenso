# Simulador del módulo de formación

Hasta que el módulo de formación entre en el repositorio del ERP, este paquete **hace de formación**. Llama a tu implementación de `ServicioGeneral` y lanza los avisos de hitos como lo hará el módulo real, y escucha tus eventos. En cada paso **comprueba que cumples el contrato** (`app/Contratos/ServicioGeneral`).

En jerga de pruebas es un *driver*: un doble de prueba que sustituye a quien llama. Es **temporal**: cuando llegue formación de verdad, se borra (ver [Retirarlo](#retirarlo)).

## Qué hay

| Ruta | Qué es | ¿Se queda? |
|---|---|---|
| `app/Contratos/ServicioGeneral/` | El contrato: interfaz, DTOs, excepción y eventos | **Sí, para siempre** |
| `app/Simulador/Formacion/` | El simulador y sus documentos de ejemplo (`documentos/*.json`) | No |
| `app/Console/Commands/SimularFormacion.php` | El comando `php artisan formacion:simular` | No |
| `app/Listeners/ComprobarEventosDelErp.php` | Hace de formación al recibir tus eventos | No |
| `tests/Feature/ContratoFormacionTest.php` | Pruebas de contrato para tu batería | No |

Los ficheros del contrato se **generan** desde `contrato_servicio_general.php`, en el proyecto de formación. No los edites aquí: si algo del contrato no te encaja, se cambia allí y se regeneran.

## Instalación

1. Copia `app/` y `tests/` en la raíz del repositorio. No pisa ningún fichero tuyo.
2. Registra tu implementación en `AppServiceProvider::register()`:

   ```php
   $this->app->bind(\App\Contratos\ServicioGeneral\ServicioGeneral::class, TuImplementacion::class);
   ```

Nada más: Laravel descubre solo el comando y el listener. Compruébalo con `php artisan event:list`, que debe mostrar `ComprobarEventosDelErp` en tus tres eventos.

Mientras no hagas el paso 2, el comando te dice qué falta y las pruebas de contrato se saltan, así que tu batería no se rompe.

## Uso

```powershell
php artisan formacion:simular --deshacer   # prueba completa sin dejar nada en la BD
php artisan formacion:simular              # lo mismo, pero se queda (para verlo en tu interfaz)
php artisan formacion:simular registro     # qué se ha mandado y qué eventos tuyos han llegado
```

| Escenario | Qué hace formación | Qué comprueba |
|---|---|---|
| `todo` (por defecto) | `presupuesto` + `minimo` + `pedido` + `anular` | Todo lo de esas filas |
| `presupuesto` | Alta del presupuesto Backend (11 líneas, 11.100 €), versión 2 y alta repetida | La referencia cabe en 40 caracteres; la versión 2 devuelve la misma referencia; el alta repetida lanza una excepción y no duplica |
| `minimo` | Presupuesto PRL con 5 alumnos y mínimo de 8 (960 €, con línea de mínimo) | Que lo registras |
| `pedido` | Tres pedidos: un particular nuevo, el mismo particular con su ficha y el mismo NIF "como nuevo" | Hay pedido y ficha en `empresas`; no duplicas al particular |
| `anular` | `anular()` del último pedido simulado o de `--ref` | No lanza nada |
| `hitos` | `EdicionIniciada` + `EdicionFinalizada` del último presupuesto o de `--ref` | Que tus listeners no fallen |
| `cancelacion` | `EdicionIniciada` + `EdicionCancelada` | Que tus listeners no fallen |
| `bloqueo` | Pide una versión nueva de un presupuesto ya mandado al cliente | Que lanzas `PresupuestoBloqueado` |

Opciones:
- `--empresa=<id>`: cliente de los presupuestos. Por defecto, la primera empresa activa.
- `--ref=<referencia tuya>`: para `hitos`, `cancelacion`, `bloqueo` y `anular`.
- `--deshacer`: lo ejecuta en una transacción y la deshace al final.

El comando termina con código 1 si alguna comprobación falla.

### Recorrido recomendado

1. `formacion:simular`: crea los presupuestos y pedidos `SIM-…`.
2. En tu interfaz, **acepta** el presupuesto `SIM-…-COT1`. Tu `PresupuestoAceptado` llega al listener, que comprueba la referencia, tu referencia y que sea **la última versión** (la 2). Míralo con `formacion:simular registro` o en `storage/logs/laravel.log` (busca `[simulador formación]`).
3. `formacion:simular hitos`: le llegan a tu facturación por hitos un inicio y un fin de edición.
4. **Manda al cliente** otro presupuesto simulado y ejecuta `formacion:simular bloqueo --ref=<su referencia>`.
5. **Cobra entero** un pedido simulado: tu `PedidoPagado` llega al listener.

Los hitos solo tienen sentido con un presupuesto que ya hayas aceptado: el módulo real solo crea ediciones al recibir `PresupuestoAceptado`.

## El listener: cómo reacciona formación a tus eventos

`ComprobarEventosDelErp` ignora los eventos de otros orígenes (auditorías, catering...). En los de `origen = 'formacion'` comprueba:
- que la referencia la mandó formación;
- que tu referencia es la que devolviste;
- que la versión es la última mandada;
- que la fecha tiene el formato acordado.

Si algo no cuadra, lo anota y **lanza una excepción, que deshace tu operación**, igual que hará el módulo real. Si eso te estorba mientras desarrollas, pon `ESTRICTO = false`: entonces solo lo anota.

Lo que ha mandado el simulador se guarda en `storage/app/simulador-formacion.json`. Bórralo para empezar de cero; `--deshacer` no lo toca.

## Pruebas de contrato

`tests/Feature/ContratoFormacionTest.php` pasa las mismas comprobaciones dentro de `php artisan test`, con SQLite en memoria como el resto de tu batería.

Tienes que **rellenar tres métodos** con tus servicios, porque solo tú sabes cómo se hacen en el ERP:

| Método | Qué tiene que hacer |
|---|---|
| `aceptarEnElErp($presupuestoRef)` | Lo que hace tu ERP cuando el cliente acepta |
| `mandarAlCliente($presupuestoRef)` | Mandar el presupuesto al cliente (deja de ser borrador) |
| `cobrarEntero($pedidoRef)` | Registrar cobros que cubran todo el pedido |

Mientras no los rellenes, sus cuatro pruebas salen como *incompletas* y el resto se ejecuta.

## Datos que deja

- **Referencias de formación:** todas empiezan por `SIM-` (`SIM-261118-153012-COT1`, `…-INS2`, `…-COT1-G1`). Con esa marca puedes localizar y borrar tus propuestas, encargos, facturas y cobros simulados.
- **Ficha de particular:** en `empresas` queda "Particular Simulado", con NIF `X0000002W`.

Con `--deshacer` no queda nada en la base de datos.

## Lo que no hace

- **No calcula líneas.** Manda siempre las mismas plantillas: líneas reales calculadas por formación, con repartos a 4 decimales, línea de mínimo y un recurso aparte con IVA reducido.
- **No crea ediciones ni toca tablas de formación.**
- **No prueba tu interfaz**, solo el contrato.

## Retirarlo

Cuando formación esté en el repositorio, borra:

```
app/Simulador/
app/Console/Commands/SimularFormacion.php
app/Listeners/ComprobarEventosDelErp.php
tests/Feature/ContratoFormacionTest.php
storage/app/simulador-formacion.json
```

Y deja `app/Contratos/ServicioGeneral/`. Las mismas comprobaciones pasarán a las pruebas de formación, que usarán el módulo real en lugar del simulador.
