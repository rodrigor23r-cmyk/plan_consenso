<?php

declare(strict_types=1);

namespace App\Simulador\Formacion;

/**
 * Lo que el simulador necesita de la aplicación. En el ERP lo da EntornoLaravel; separarlo
 * permite probar el simulador sin Laravel.
 */
interface Entorno
{
    /** Ejecuta $paso dentro de una transacción de BD (como hará formación) y devuelve su resultado. */
    public function enTransaccion(callable $paso): mixed;

    /** Lanza un evento de Laravel. */
    public function lanzar(object $evento): void;

    /** ¿Existe esa fila en empresas? */
    public function existeEmpresa(int $id): bool;

    /** $nivel: 'titulo' | 'ok' | 'fallo'. */
    public function informar(string $nivel, string $mensaje): void;
}
