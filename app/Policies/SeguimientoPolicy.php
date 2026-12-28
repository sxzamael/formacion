<?php

namespace App\Policies;

use App\Models\Seguimiento;
use App\Models\User;

/** Visitas y reuniones: Dirección todo; los demás, solo su zona. El formador modifica solo lo suyo; la coordinación, lo de su zona. */
class SeguimientoPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, Seguimiento $r): bool
    {
        return $u->esDireccion() || ($u->coordinacion_zona_id !== null && in_array($r->coordinacion_zona_id, [$u->coordinacion_zona_id], true));
    }

    public function create(User $u): bool
    {
        return $u->esDireccion() || $u->coordinacion_zona_id !== null;
    }

    /** El formador solo modifica lo suyo; el coordinador, lo de su zona. */
    public function update(User $u, Seguimiento $r): bool
    {
        return $u->esDireccion()
            || ($u->coordinacion_zona_id !== null && $r->coordinacion_zona_id === $u->coordinacion_zona_id && ($u->esCoordinador() || $r->formador_id === $u->id));
    }

    public function delete(User $u, Seguimiento $r): bool
    {
        return $this->update($u, $r);
    }

    public function deleteAny(User $u): bool
    {
        return false;
    }
}
