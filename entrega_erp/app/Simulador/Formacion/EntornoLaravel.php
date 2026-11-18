<?php

declare(strict_types=1);

namespace App\Simulador\Formacion;

use Closure;
use Illuminate\Support\Facades\DB;

final class EntornoLaravel implements Entorno
{
    /** @param Closure(string $nivel, string $mensaje): void $salida */
    public function __construct(private readonly Closure $salida) {}

    public function enTransaccion(callable $paso): mixed
    {
        return DB::transaction(fn () => $paso());
    }

    public function lanzar(object $evento): void
    {
        event($evento);
    }

    public function existeEmpresa(int $id): bool
    {
        return DB::table('empresas')->where('id', $id)->exists();
    }

    public function informar(string $nivel, string $mensaje): void
    {
        ($this->salida)($nivel, $mensaje);
    }
}
