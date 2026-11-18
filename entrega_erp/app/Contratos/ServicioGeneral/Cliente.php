<?php

declare(strict_types=1);

// GENERADO desde contrato_servicio_general.php con herramientas/partir_contrato.php: no editar a mano.

namespace App\Contratos\ServicioGeneral;

final readonly class Cliente
{
    private function __construct(
        public ?int $empresaId,
        public ?string $nombre = null,
        public ?string $nif = null,
        public ?string $email = null,
        public ?string $direccion = null,
    ) {}

    /** Empresa, o particular que ya tiene ficha: empresas.id del ERP. */
    public static function existente(int $empresaId): self
    {
        return new self($empresaId);
    }

    /** Particular que compra por primera vez: el ERP lo da de alta en empresas. */
    public static function particularNuevo(string $nombre, string $nif, string $email, string $direccion): self
    {
        return new self(null, $nombre, $nif, $email, $direccion);
    }
}
