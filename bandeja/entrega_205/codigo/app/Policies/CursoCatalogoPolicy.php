<?php

namespace App\Policies;

use App\Models\CursoCatalogo;
use App\Models\Usuario;

/**
 * ¿Puede este usuario hacer esto con el catálogo de cursos?
 * Laravel la encuentra sola por el nombre (CursoCatalogo → CursoCatalogoPolicy).
 *
 * Solo responde "¿esta persona puede?". Las reglas que dependen de los datos
 * (por ejemplo, las horas de un curso con ediciones) las comprueba el servicio.
 *
 * esAdministrador(), tieneNivel() y puedeAccederModulo() ya devuelven false si la cuenta está desactivada.
 */
final class CursoCatalogoPolicy
{
    /**
     * Ver el listado: el administrador, y el comercial que puede ver propuestas.
     *
     * El catálogo no tiene permiso propio en la matriz de roles: se apoya en el de propuestas,
     * que es donde el comercial ofrece los cursos. Así, si un administrador le retira ese permiso
     * (Administración → Roles y permisos), también deja de ver el catálogo.
     */
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->esAdministrador()
            || ($usuario->tieneNivel('comercial') && $usuario->puedeAccederModulo('propuestas', 'ver'));
    }

    /** Dar de alta un curso: solo el administrador. */
    public function create(Usuario $usuario): bool
    {
        return $usuario->esAdministrador();
    }

    /** Cambiar un curso (también activarlo o desactivarlo): solo el administrador. */
    public function update(Usuario $usuario, CursoCatalogo $curso): bool
    {
        return $usuario->esAdministrador();
    }

    /**
     * Borrar un curso: solo el administrador.
     * Si el curso se ha usado (ediciones, itinerarios) lo rechaza el servicio BorrarCurso, no la Policy:
     * eso depende de los datos, no de quién lo pide.
     */
    public function delete(Usuario $usuario, CursoCatalogo $curso): bool
    {
        return $usuario->esAdministrador();
    }
}
