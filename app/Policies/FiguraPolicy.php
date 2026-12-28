<?php

namespace App\Policies;

use App\Models\Figura;
use App\Models\User;

/** Padrón: Dirección todo; los demás, solo figuras de su zona. Solo la Dirección borra, y solo si la figura no tiene participaciones. */
class FiguraPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, Figura $f): bool
    {
        return $u->esDireccion() || ($u->coordinacion_zona_id !== null && $f->coordinacion_zona_id === $u->coordinacion_zona_id);
    }

    public function create(User $u): bool
    {
        return $u->esDireccion() || $u->coordinacion_zona_id !== null;
    }

    public function update(User $u, Figura $f): bool
    {
        return $this->view($u, $f);
    }

    public function delete(User $u, Figura $f): bool
    {
        return $u->esDireccion() && ! $f->participaciones()->exists();
    }

    public function deleteAny(User $u): bool
    {
        return false;
    }
}
